<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/CarService.php';

if (!function_exists('app_url')) {
    function app_url(): string
    {
        return rtrim(getenv('APP_URL') ?: '', '/');
    }
}

if (!function_exists('site_url')) {
    function site_url(string $path): string
    {
        return app_url() . '/' . ltrim($path, '/');
    }
}

/**
 * ReportService — Paid Buyer Decision Report business engine.
 *
 * Implements the paid-vision-launch specification:
 * - Fixed price (299 CZK default)
 * - Server-controlled checkout creation
 * - Idempotent payment fulfilment via signed webhook or verified sandbox confirmation
 * - Immutable frozen JSON report snapshots
 * - Secure opaque 64-char token access
 */

function get_report_price_czk(): int
{
    $env = getenv('REPORT_PRICE_CZK');
    return $env ? max(1, (int)$env) : 299;
}

function get_report_currency(): string
{
    return 'CZK';
}

function create_report_request(string $carId, string $email): array
{
    $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Please provide a valid email address.');
    }

    $cars = load_cars();
    $car = find_car($cars, $carId);
    if (!$car) {
        throw new RuntimeException('Car listing not found.');
    }

    $db = seed_and_get_db();
    $requestId = 'req_' . bin2hex(random_bytes(12));
    $now = date('c');
    $amount = get_report_price_czk();
    $currency = get_report_currency();
    $dataState = $car['freshness_status'] === 'fresh' && ($car['source_enabled'] ?? false)
        ? 'source_verified'
        : ($car['freshness_status'] === 'stale' ? 'stale' : 'demo_seeded');

    $stmt = $db->prepare(
        'INSERT INTO report_requests (id, car_id, email, amount_czk, currency, status, data_state, projection_version, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $requestId,
        $carId,
        $email,
        $amount,
        $currency,
        'pending',
        $dataState,
        'v1',
        $now
    ]);

    return [
        'request_id' => $requestId,
        'car' => $car,
        'email' => $email,
        'amount_czk' => $amount,
        'currency' => $currency,
        'data_state' => $dataState,
    ];
}

function get_report_request(string $requestId): ?array
{
    $db = seed_and_get_db();
    $stmt = $db->prepare('SELECT * FROM report_requests WHERE id = ? LIMIT 1');
    $stmt->execute([$requestId]);
    $req = $stmt->fetch();
    return $req ?: null;
}

function create_checkout_session(string $requestId, string $successUrl, string $cancelUrl): array
{
    $req = get_report_request($requestId);
    if (!$req) {
        throw new RuntimeException('Report request not found.');
    }

    $cars = load_cars();
    $car = find_car($cars, $req['car_id']);
    $carTitle = $car ? ($car['year'] . ' ' . $car['make'] . ' ' . $car['model']) : 'Vehicle';

    $stripeSecret = getenv('STRIPE_SECRET_KEY');
    $forceSandbox = getenv('FORCE_SANDBOX_CHECKOUT') === '1';

    if ($stripeSecret && !$forceSandbox) {
        // Live/Test Stripe Checkout integration
        $postData = http_build_query([
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'customer_email' => $req['email'],
            'client_reference_id' => $requestId,
            'success_url' => $successUrl . (str_contains($successUrl, '?') ? '&' : '?') . 'session_id={CHECKOUT_SESSION_ID}&req=' . urlencode($requestId),
            'cancel_url' => $cancelUrl,
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => strtolower($req['currency']),
                        'unit_amount' => $req['amount_czk'] * 100, // in cents/heller
                        'product_data' => [
                            'name' => "Buyer Decision Report — {$carTitle}",
                            'description' => "Deterministic 200k km repair projection, parts cost matrix, and market analysis for {$carTitle}.",
                        ],
                    ],
                    'quantity' => 1,
                ]
            ],
            'metadata' => [
                'request_id' => $requestId,
                'car_id' => $req['car_id'],
            ],
        ]);

        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $stripeSecret . ':');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
        $resp = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $session = json_decode($resp, true);
        if ($status === 200 && isset($session['url'])) {
            return [
                'provider' => 'stripe',
                'session_id' => $session['id'],
                'checkout_url' => $session['url'],
            ];
        }
    }

    // Default Sandbox checkout (zero external dependencies required)
    $sandboxSessionId = 'cs_sandbox_' . bin2hex(random_bytes(12));
    return [
        'provider' => 'sandbox',
        'session_id' => $sandboxSessionId,
        'checkout_url' => site_url('/checkout/sandbox?req=' . urlencode($requestId) . '&session_id=' . urlencode($sandboxSessionId)),
    ];
}

function fulfill_payment(string $requestId, string $provider, ?string $providerSessionId, string $providerEventId, int $amountCzk, array $payload = []): array
{
    $db = seed_and_get_db();

    // Idempotency: Check if this payment event was already handled
    $stmt = $db->prepare('SELECT * FROM payments WHERE provider_event_id = ? LIMIT 1');
    $stmt->execute([$providerEventId]);
    $existingPayment = $stmt->fetch();
    if ($existingPayment) {
        $existingReport = get_report_by_request_id($requestId);
        if ($existingReport) {
            return $existingReport;
        }
    }

    $req = get_report_request($requestId);
    if (!$req) {
        throw new RuntimeException("Report request '{$requestId}' not found during fulfillment.");
    }

    $cars = load_cars();
    $car = find_car($cars, $req['car_id']);
    if (!$car) {
        throw new RuntimeException("Car '{$req['car_id']}' not found.");
    }

    $now = date('c');

    // 1. Record the confirmed payment
    $stmt = $db->prepare(
        'INSERT OR IGNORE INTO payments (request_id, provider, provider_session_id, provider_event_id, status, amount_czk, payload_json, paid_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $requestId,
        $provider,
        $providerSessionId,
        $providerEventId,
        'confirmed',
        $amountCzk,
        json_encode($payload),
        $now
    ]);

    // 2. Mark report request as paid
    $stmt = $db->prepare("UPDATE report_requests SET status = 'paid', paid_at = ? WHERE id = ?");
    $stmt->execute([$now, $requestId]);

    // 3. Generate frozen immutable snapshot
    $annualKm = 15000;
    $projection = project_to_target($car, $annualKm);
    $similar = similar_cars($cars, $car['id'], 3);

    $snapshot = [
        'version' => 'v1',
        'generated_at' => $now,
        'request' => [
            'id' => $requestId,
            'email' => $req['email'],
            'amount_czk' => $amountCzk,
            'currency' => $req['currency'],
            'data_state' => $req['data_state'],
        ],
        'car' => [
            'id' => $car['id'],
            'make' => $car['make'],
            'model' => $car['model'],
            'trim' => $car['trim'] ?? null,
            'year' => $car['year'],
            'mileage_km' => $car['mileage_km'],
            'price_czk' => $car['price_czk'],
            'fuel' => $car['fuel'],
            'transmission' => $car['transmission'],
            'body_type' => $car['body_type'] ?? null,
            'exterior_color' => $car['exterior_color'] ?? null,
            'image_url' => $car['image_url'] ?? null,
            'longevity_score' => $car['longevity_score'],
            'avg_annual_repair_czk' => $car['avg_annual_repair_czk'],
            'timeless' => $car['timeless'] ?? false,
            'timeless_note' => $car['timeless_note'] ?? null,
            'source_name' => $car['source_name'] ?? 'Curated seed',
            'scraped_at' => $car['scraped_at'] ?? $now,
            'lat' => $car['lat'] ?? null,
            'lng' => $car['lng'] ?? null,
        ],
        'market' => $car['market'] ?? null,
        'projection' => $projection,
        'repair_items' => $car['common_failures'],
        'similar_summary' => array_map(fn($s) => [
            'id' => $s['car']['id'],
            'title' => $s['car']['year'] . ' ' . $s['car']['make'] . ' ' . $s['car']['model'],
            'score' => $s['score'],
            'price_czk' => $s['car']['price_czk'],
            'avg_annual_repair_czk' => $s['car']['avg_annual_repair_czk'],
        ], $similar),
        'disclaimer' => 'Deterministic cost projections are synthesized from empirical automotive repair catalogs and fleet longevity curves. This report does not replace an in-person mechanical inspection.',
    ];

    $reportId = 'rep_' . bin2hex(random_bytes(12));
    $accessToken = bin2hex(random_bytes(32)); // 64-character high entropy token
    $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    $stmt = $db->prepare(
        'INSERT INTO reports (id, request_id, car_id, access_token, snapshot_json, generated_at, expires_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $reportId,
        $requestId,
        $car['id'],
        $accessToken,
        $snapshotJson,
        $now,
        null // lifetime access
    ]);

    // 4. Record operations event
    $stmt = $db->prepare('INSERT INTO operations_events (type, severity, payload_json, created_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        'report_fulfilled',
        'info',
        json_encode(['report_id' => $reportId, 'request_id' => $requestId, 'car_id' => $car['id'], 'amount' => $amountCzk]),
        $now
    ]);

    return [
        'id' => $reportId,
        'request_id' => $requestId,
        'car_id' => $car['id'],
        'access_token' => $accessToken,
        'snapshot' => $snapshot,
        'generated_at' => $now,
    ];
}

function get_report_by_token(string $token): ?array
{
    $token = trim($token);
    if (empty($token) || strlen($token) < 16) {
        return null;
    }

    $db = seed_and_get_db();
    $stmt = $db->prepare('SELECT * FROM reports WHERE access_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $snapshot = json_decode($row['snapshot_json'], true);
    return [
        'id' => $row['id'],
        'request_id' => $row['request_id'],
        'car_id' => $row['car_id'],
        'access_token' => $row['access_token'],
        'snapshot' => $snapshot,
        'generated_at' => $row['generated_at'],
    ];
}

function get_report_by_request_id(string $requestId): ?array
{
    $db = seed_and_get_db();
    $stmt = $db->prepare('SELECT * FROM reports WHERE request_id = ? LIMIT 1');
    $stmt->execute([$requestId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $snapshot = json_decode($row['snapshot_json'], true);
    return [
        'id' => $row['id'],
        'request_id' => $row['request_id'],
        'car_id' => $row['car_id'],
        'access_token' => $row['access_token'],
        'snapshot' => $snapshot,
        'generated_at' => $row['generated_at'],
    ];
}
