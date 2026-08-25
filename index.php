<?php
/**
 * Front controller. One entry point: routes to a page or a JSON API.
 *
 *   /                     → home (listing + filters)
 *   /car.php?id=          → car detail
 *   /report?token=        → Buyer Decision Report (immutable snapshot)
 *   /checkout             → create report checkout
 *   /checkout/sandbox     → sandbox test checkout simulator
 *   /analytics            → market overview & longevity intelligence
 *   /methodology          → calculation methodology & wear curves
 *   /faq                  → frequently asked questions
 *   /terms                → terms of service & refund policy
 *   /privacy              → GDPR privacy policy
 *   /api/cars             → JSON list (respects same filters as UI)
 *   /api/car.php?id=      → JSON single car + projection + similar
 *   /api/checkout         → JSON create checkout session
 *   /api/webhook          → payment webhook receiver
 *   /api/report?token=    → JSON report snapshot
 *
 * The viewer consumes the same API — the API is the product.
 */

require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Inventory.php';
require __DIR__ . '/src/CarService.php';
require __DIR__ . '/src/ReportService.php';
require __DIR__ . '/src/OpenspecService.php';

// Seed from JSON on first boot. The SSG render subprocess sets TIMLESS_SSG=1
// and preloads the dataset via load_cars()'s fast-path, so it never needs the
// DB — skipping this avoids ~624 queries of migration work per page.
if (getenv('TIMLESS_SSG') !== '1') {
    seed_from_json();
}

// --- Environment-aware config -----------------------------------------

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

$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = trim($rawPath, '/');

// --- CORS preflight ---------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS' && str_starts_with($rawPath, '/api/')) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    http_response_code(204);
    exit;
}

// --- SEO & Static Feeds -----------------------------------------------

if ($path === 'robots.txt') {
    page_robots();
    exit;
}

if ($path === 'sitemap.xml') {
    page_sitemap();
    exit;
}

// --- Health -----------------------------------------------------------

if ($path === 'health') {
    page_health();
    exit;
}

// --- JSON API ---------------------------------------------------------

if ($path === 'api' || $path === 'api/') {
    api_index();
    exit;
}

if (str_starts_with($path, 'api/')) {
    $sub = substr($path, 4); // after 'api/'
    
    if ($sub === 'cars' || $sub === 'cars/') {
        api_list();
        exit;
    }
    if ($sub === 'car' || $sub === 'car.php' || str_starts_with($sub, 'car?')) {
        api_one($_GET['id'] ?? '');
        exit;
    }
    if ($sub === 'analytics' || $sub === 'analytics/') {
        api_analytics();
        exit;
    }
    if (str_starts_with($sub, 'repair-items')) {
        api_repair_items($_GET['car_id'] ?? '');
        exit;
    }
    if (str_starts_with($sub, 'openspecs')) {
        openspec_api_index();
        exit;
    }
    if ($sub === 'checkout' || $sub === 'checkout/') {
        api_checkout();
        exit;
    }
    if ($sub === 'webhook' || $sub === 'webhook/') {
        api_webhook();
        exit;
    }
    if ($sub === 'report' || $sub === 'report.php') {
        api_report($_GET['token'] ?? '');
        exit;
    }
    
    json(['error' => 'API endpoint not found'], 404);
    exit;
}

// --- Checkout & Report Routes -----------------------------------------

if ($path === 'checkout') {
    page_checkout();
    exit;
}

if ($path === 'checkout/sandbox') {
    page_checkout_sandbox();
    exit;
}

if ($path === 'checkout/sandbox/confirm') {
    page_checkout_sandbox_confirm();
    exit;
}

if ($path === 'checkout/success') {
    page_checkout_success();
    exit;
}

if ($path === 'checkout/cancel') {
    page_checkout_cancel();
    exit;
}

if ($path === 'report' || $path === 'report.php') {
    page_report($_GET['token'] ?? '');
    exit;
}

// --- Trust & Content Pages --------------------------------------------

if ($path === 'methodology') {
    page_methodology();
    exit;
}

if ($path === 'terms') {
    page_terms();
    exit;
}

if ($path === 'privacy') {
    page_privacy();
    exit;
}

if ($path === 'faq') {
    page_faq();
    exit;
}

if ($path === 'openspecs' || $path === 'openspec') {
    page_openspecs();
    exit;
}

if ($path === 'analytics' || $path === 'analytics.php') {
    page_analytics();
    exit;
}

if ($path === 'car.php' || $path === 'car') {
    page_car($_GET['id'] ?? '');
    exit;
}

// Default: Home listing feed
page_home();

// --- controllers ------------------------------------------------------

function filters_from_request(): array
{
    $f = [];
    if (isset($_GET['min_longevity']) && $_GET['min_longevity'] !== '') $f['min_longevity'] = $_GET['min_longevity'];
    if (isset($_GET['max_price']) && $_GET['max_price'] !== '') $f['max_price'] = $_GET['max_price'];
    if (isset($_GET['max_mileage']) && $_GET['max_mileage'] !== '') $f['max_mileage'] = $_GET['max_mileage'];
    if (isset($_GET['max_tco']) && $_GET['max_tco'] !== '') $f['max_tco'] = $_GET['max_tco'];
    if (isset($_GET['q']) && $_GET['q'] !== '') $f['q'] = $_GET['q'];
    if (isset($_GET['search']) && $_GET['search'] !== '') $f['search'] = $_GET['search'];
    if (isset($_GET['preset']) && $_GET['preset'] !== '') $f['preset'] = $_GET['preset'];
    if (isset($_GET['saved_ids']) && $_GET['saved_ids'] !== '') $f['saved_ids'] = $_GET['saved_ids'];
    if (isset($_GET['make']) && $_GET['make'] !== '') $f['make'] = $_GET['make'];
    if (isset($_GET['transmission']) && $_GET['transmission'] !== '') $f['transmission'] = $_GET['transmission'];
    if (isset($_GET['fuel']) && $_GET['fuel'] !== '') $f['fuel'] = $_GET['fuel'];
    if (isset($_GET['body_type']) && $_GET['body_type'] !== '') $f['body_type'] = $_GET['body_type'];
    if (isset($_GET['timeless'])) $f['timeless'] = $_GET['timeless'];
    if (isset($_GET['lat']) && $_GET['lat'] !== '') $f['lat'] = $_GET['lat'];
    if (isset($_GET['lng']) && $_GET['lng'] !== '') $f['lng'] = $_GET['lng'];
    if (isset($_GET['max_dist_km']) && $_GET['max_dist_km'] !== '') $f['max_dist_km'] = $_GET['max_dist_km'];
    return $f;
}

function get_sorted_filtered_cars(): array
{
    $f = filters_from_request();
    $sort = $_GET['sort'] ?? 'deal';
    $dir = in_array($sort, ['price_asc', 'repair', 'mileage_asc', 'deal']) ? 'asc' : 'desc';
    $sortBy = match ($sort) {
        'deal' => 'deal',
        'simplicity' => 'simplicity',
        'price_asc', 'price_desc' => 'price',
        'distance' => 'distance',
        'value' => 'value',
        'newest' => 'newest',
        'repair' => 'repair',
        'mileage_asc' => 'mileage',
        'year' => 'year',
        default => 'longevity',
    };
    return sort_cars(filter_cars(load_cars(), $f), $sortBy, $dir);
}

function api_list(): void
{
    $cars = get_sorted_filtered_cars();
    json([
        'count'          => count($cars),
        'last_scrape_at' => last_scrape_at(),
        'coverage'       => inventory_coverage(),
        'cars'           => array_map('api_car_summary', $cars),
    ]);
}

function api_index(): void
{
    json([
        'name' => 'Timeless API',
        'version' => '2.0.0',
        'data_state' => 'demo_seeded',
        'endpoints' => [
            ['path' => '/api/cars', 'method' => 'GET', 'description' => 'Filtered, sorted car list with longevity & TCO metrics.'],
            ['path' => '/api/car.php?id=', 'method' => 'GET', 'description' => 'Single car + deterministic cost projection + similar cars.'],
            ['path' => '/api/analytics', 'method' => 'GET', 'description' => 'Market overview, price by make, common repairs, longevity by make.'],
            ['path' => '/api/repair-items?car_id=', 'method' => 'GET', 'description' => 'Repair profile for a car: parts, trigger km, costs, sourcing.'],
            ['path' => '/api/checkout', 'method' => 'POST', 'description' => 'Create a hosted checkout session for a Buyer Decision Report.'],
            ['path' => '/api/webhook', 'method' => 'POST', 'description' => 'Payment provider webhook endpoint for idempotent report fulfilment.'],
            ['path' => '/api/report?token=', 'method' => 'GET', 'description' => 'Fetch immutable Buyer Decision Report JSON snapshot by token.'],
            ['path' => '/api/openspecs', 'method' => 'GET', 'description' => 'OpenSpec capability specs & change proposals.'],
            ['path' => '/health', 'method' => 'GET', 'description' => 'System readiness, car count, data state, and scrape timestamps.'],
        ],
    ]);
}

function api_car_summary(array $c): array
{
    return [
        'id' => $c['id'],
        'make' => $c['make'], 'model' => $c['model'], 'year' => $c['year'],
        'mileage_km' => $c['mileage_km'], 'price_czk' => $c['price_czk'],
        'fuel' => $c['fuel'], 'transmission' => $c['transmission'],
        'trim' => $c['trim'] ?? null,
        'body_type' => $c['body_type'] ?? null,
        'exterior_color' => $c['exterior_color'] ?? null,
        'image_url' => $c['image_url'] ?? null,
        'media' => $c['media'] ?? [],
        'image_count' => $c['image_count'] ?? 0,
        'image_provenance' => $c['image_provenance'] ?? null,
        'has_advert_image' => $c['has_advert_image'] ?? false,
        'timeless' => $c['timeless'] ?? false,
        'longevity_score' => $c['longevity_score'],
        'avg_annual_repair_czk' => $c['avg_annual_repair_czk'],
        'common_failures' => $c['common_failures'],
        'market' => $c['market'] ?? null,
        'scraped_at' => $c['scraped_at'] ?? null,
        'last_seen_at' => $c['last_seen_at'] ?? null,
        'freshness_status' => $c['freshness_status'] ?? 'unknown',
        'availability' => $c['availability'] ?? 'unknown',
        'available_now' => $c['available_now'] ?? false,
        'source_key' => $c['source_key'] ?? null,
        'source_enabled' => $c['source_enabled'] ?? false,
        'source_name' => $c['source_name'] ?? null,
        'timeless_note' => $c['timeless_note'] ?? null,
        'lat' => $c['lat'] ?? null,
        'lng' => $c['lng'] ?? null,
        'distance_km' => $c['_distance_km'] ?? null,
        'url' => site_url('/car.php?id=' . urlencode($c['id'])),
    ];
}

function api_one(string $id): void
{
    $cars = load_cars();
    $car = find_car($cars, $id);
    if (!$car) {
        json(['error' => 'not found'], 404);
        return;
    }
    $annual_km = (int) ($_GET['annual_km'] ?? 15000);
    if ($annual_km < 1000) $annual_km = 15000;
    json([
        'car'        => api_car_summary($car),
        'projection' => project_to_target($car, $annual_km),
        'similar'    => array_map(
            fn($s) => ['score' => $s['score'], 'breakdown' => $s['breakdown'], 'car' => api_car_summary($s['car'])],
            similar_cars($cars, $id)
        ),
    ]);
}

function openspec_api_index(): void
{
    $artifact = $_GET['artifact'] ?? null;
    $change = $_GET['change'] ?? null;

    if ($artifact && $change) {
        openspec_api_artifact($change, $artifact, $_GET['cap'] ?? null);
        return;
    }

    json(openspec_index());
}

function openspec_api_artifact(string $change, string $artifact, ?string $cap): void
{
    $dir = openspec_dir() . '/changes/' . $change;
    if (!is_dir($dir)) {
        http_response_code(404);
        echo '<p class="gray">Change not found.</p>';
        return;
    }

    $content = null;
    switch ($artifact) {
        case 'proposal': $content = openspec_read($dir . '/proposal.md'); break;
        case 'design':   $content = openspec_read($dir . '/design.md'); break;
        case 'tasks':    $content = openspec_read($dir . '/tasks.md'); break;
        case 'spec':
            if ($cap) $content = openspec_read($dir . '/specs/' . $cap . '/spec.md');
            break;
    }

    if ($content === null) {
        http_response_code(404);
        echo '<p class="gray">Artifact not found.</p>';
        return;
    }

    echo markdown_html($content);
}

function markdown_html(string $md): string
{
    $lines = explode("\n", $md);
    $html = '';
    $inList = false;

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '') {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            continue;
        }

        if (preg_match('/^---+$/', $trimmed)) {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            $html .= '<hr style="border:none;border-top:1px solid var(--border);margin:var(--space-4) 0">';
            continue;
        }

        if (preg_match('/^(#{1,6})\s+(.+)$/', $trimmed, $m)) {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            $level = strlen($m[1]);
            $text = htmlspecialchars($m[2]);
            $tag = 'h' . $level;
            $class = $level <= 2 ? 'fw6 u-mt-4 u-mb-2' : 'fw5 u-mt-3 u-mb-2';
            $html .= "<{$tag} class=\"{$class}\">{$text}</{$tag}>";
            continue;
        }

        if (preg_match('/^>\s?(.+)$/', $trimmed, $m)) {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            $html .= '<blockquote class="surface--callout text-secondary u-mb-3">' . inline($m[1]) . '</blockquote>';
            continue;
        }

        if (preg_match('/^- \[([ x])\]\s+(.+)$/', $trimmed, $m)) {
            if (!$inList) { $html .= '<ul style="list-style:none;padding:0;margin:var(--space-2) 0">'; $inList = true; }
            $checked = $m[1] === 'x';
            $icon = $checked ? '☑' : '☐';
            $style = $checked ? 'color:var(--text-tertiary);text-decoration:line-through;padding:4px 0;' : 'color:var(--text);padding:4px 0;';
            $html .= "<li style=\"{$style}\"><span style=\"margin-right:var(--space-2)\">{$icon}</span>" . inline($m[2]) . '</li>';
            continue;
        }

        if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m)) {
            if (!$inList) { $html .= '<ul style="list-style:disc;padding-left:var(--space-4);margin:var(--space-2) 0">'; $inList = true; }
            $html .= '<li style="color:var(--text);padding:2px 0">' . inline($m[1]) . '</li>';
            continue;
        }

        if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m)) {
            if (!$inList) { $html .= '<ol style="padding-left:var(--space-4);margin:var(--space-2) 0">'; $inList = true; }
            $html .= '<li style="color:var(--text);padding:2px 0">' . inline($m[1]) . '</li>';
            continue;
        }

        if (strncmp($trimmed, '```', 3) === 0) {
            continue;
        }

        if ($inList) { $html .= '</ul>'; $inList = false; }
        $html .= '<p class="u-mb-2 text-secondary">' . inline($line) . '</p>';
    }
    if ($inList) $html .= '</ul>';

    return $html;
}

function inline(string $text): string
{
    $text = htmlspecialchars($text);
    $text = preg_replace('/`([^`]+)`/', '<code class="mono" style="background:var(--surface-2);padding:2px 6px;border-radius:var(--radius)">$1</code>', $text);
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong style="color:var(--text)">$1</strong>', $text);
    $text = preg_replace('/\[([^\]]+)\]\(([^\)]+)\)/', '<a href="$2" style="color:var(--accent);text-decoration:underline">$1</a>', $text);
    return $text;
}

function json(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

// --- Page & API Controllers -------------------------------------------

function page_home(): void
{
    $cars = get_sorted_filtered_cars();
    $f = filters_from_request();
    $show_hero = empty($f);
    if (isset($_SERVER['HTTP_HX_REQUEST']) || isset($_GET['partial'])) {
        echo render_feed_results($cars, false);
        return;
    }
    $all_cars = load_cars();
    $facets = car_facets($all_cars);
    $search_hints = search_hints($all_cars);
    require __DIR__ . '/views/home.php';
}

function page_car(string $id): void
{
    $cars = load_cars();
    $car = find_car($cars, $id);
    if (!$car) {
        http_response_code(404);
        echo 'Not found';
        return;
    }
    $annual_km = (int) ($_GET['annual_km'] ?? 15000);
    if ($annual_km < 1000) $annual_km = 15000;
    $projection = project_to_target($car, $annual_km);
    $similar = similar_cars($cars, $id);

    $currIndex = 0;
    foreach ($cars as $idx => $c) {
        if ($c['id'] === $id) {
            $currIndex = $idx;
            break;
        }
    }
    $totalCars = count($cars);
    $prevCar = $currIndex > 0 ? $cars[$currIndex - 1] : $cars[$totalCars - 1];
    $nextCar = $currIndex < ($totalCars - 1) ? $cars[$currIndex + 1] : $cars[0];
    $carRank = $currIndex + 1;

    $failure_groups = [];
    foreach ($car['common_failures'] as $i => $fl) {
        $fl['_i'] = $i;
        $cat = $fl['category'] ?? 'other';
        $failure_groups[$cat][] = $fl;
    }
    require __DIR__ . '/views/car.php';
}

function page_checkout(): void
{
    $carId = $_POST['car_id'] ?? $_GET['car_id'] ?? '';
    $email = $_POST['email'] ?? $_GET['email'] ?? '';

    if (!$carId || !$email) {
        header('Location: ' . site_url('/'));
        exit;
    }

    try {
        $req = create_report_request($carId, $email);
        $successUrl = site_url('/checkout/success?req=' . urlencode($req['request_id']));
        $cancelUrl = site_url('/car.php?id=' . urlencode($carId));
        $session = create_checkout_session($req['request_id'], $successUrl, $cancelUrl);
        header('Location: ' . $session['checkout_url']);
        exit;
    } catch (Throwable $e) {
        http_response_code(400);
        echo '<h1>Checkout Error</h1><p>' . htmlspecialchars($e->getMessage()) . '</p><p><a href="' . site_url('/car.php?id=' . urlencode($carId)) . '">← Back to listing</a></p>';
        exit;
    }
}

function page_checkout_sandbox(): void
{
    $requestId = $_GET['req'] ?? '';
    $sessionId = $_GET['session_id'] ?? ('cs_sandbox_' . bin2hex(random_bytes(8)));
    $req = get_report_request($requestId);
    if (!$req) {
        http_response_code(404);
        echo 'Report request not found';
        return;
    }
    $cars = load_cars();
    $reqCar = find_car($cars, $req['car_id']);
    if (!$reqCar) {
        http_response_code(404);
        echo 'Car not found';
        return;
    }
    require __DIR__ . '/views/checkout_sandbox.php';
}

function page_checkout_sandbox_confirm(): void
{
    $requestId = $_POST['req'] ?? '';
    $sessionId = $_POST['session_id'] ?? ('cs_sandbox_' . bin2hex(random_bytes(8)));
    $req = get_report_request($requestId);
    if (!$req) {
        http_response_code(404);
        echo 'Report request not found';
        return;
    }
    $eventId = 'evt_sandbox_' . bin2hex(random_bytes(10));
    $report = fulfill_payment($req['id'], 'sandbox', $sessionId, $eventId, (int)$req['amount_czk'], [
        'mode' => 'sandbox_test_payment',
        'confirmed_at' => date('c'),
    ]);
    header('Location: ' . site_url('/checkout/success?req=' . urlencode($req['id'])));
    exit;
}

function page_checkout_success(): void
{
    $requestId = $_GET['req'] ?? '';
    $report = get_report_by_request_id($requestId);
    if (!$report) {
        http_response_code(404);
        echo 'Report not found or processing. Please check your email or refresh in a moment.';
        return;
    }
    require __DIR__ . '/views/checkout_success.php';
}

function page_checkout_cancel(): void
{
    header('Location: ' . site_url('/'));
    exit;
}

function page_report(string $token): void
{
    $token = trim($token);
    $report = get_report_by_token($token);
    if (!$report) {
        http_response_code(404);
        $title = 'Report Not Found — Timeless';
        ob_start();
        ?>
        <div class="container--narrow u-mt-5 u-mb-8 u-text-center">
          <div class="surface" style="padding:var(--space-6)">
            <h1 style="font-size:var(--font-size-2xl);margin-bottom:var(--space-2)">Report Not Found</h1>
            <p class="text-secondary text-sm u-mb-4">
              The decision report access token is missing, expired, or invalid.
            </p>
            <a href="/" class="btn-apply">← Browse Cars</a>
          </div>
        </div>
        <?php
        $content = ob_get_clean();
        require __DIR__ . '/views/layout.php';
        return;
    }
    require __DIR__ . '/views/report.php';
}

function page_methodology(): void
{
    require __DIR__ . '/views/methodology.php';
}

function page_terms(): void
{
    require __DIR__ . '/views/terms.php';
}

function page_privacy(): void
{
    require __DIR__ . '/views/privacy.php';
}

function page_faq(): void
{
    require __DIR__ . '/views/faq.php';
}

function page_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /report?*\n";
    echo "Disallow: /checkout\n";
    echo "Disallow: /api/webhook\n\n";
    echo "Sitemap: " . site_url('/sitemap.xml') . "\n";
    exit;
}

function page_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $cars = load_cars();
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    echo '  <url><loc>' . site_url('/') . '</loc><changefreq>hourly</changefreq><priority>1.0</priority></url>' . "\n";
    echo '  <url><loc>' . site_url('/analytics') . '</loc><changefreq>daily</changefreq><priority>0.8</priority></url>' . "\n";
    echo '  <url><loc>' . site_url('/methodology') . '</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>' . "\n";
    echo '  <url><loc>' . site_url('/faq') . '</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>' . "\n";
    echo '  <url><loc>' . site_url('/terms') . '</loc><changefreq>monthly</changefreq><priority>0.5</priority></url>' . "\n";
    echo '  <url><loc>' . site_url('/privacy') . '</loc><changefreq>monthly</changefreq><priority>0.5</priority></url>' . "\n";
    echo '  <url><loc>' . site_url('/openspecs') . '</loc><changefreq>weekly</changefreq><priority>0.6</priority></url>' . "\n";
    foreach ($cars as $c) {
        echo '  <url><loc>' . site_url('/car.php?id=' . urlencode($c['id'])) . '</loc><changefreq>daily</changefreq><priority>0.9</priority></url>' . "\n";
    }
    echo '</urlset>' . "\n";
    exit;
}

function api_checkout(): void
{
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $carId = $input['car_id'] ?? '';
    $email = $input['email'] ?? '';

    if (!$carId || !$email) {
        json(['error' => 'car_id and valid email required'], 400);
        return;
    }

    try {
        $req = create_report_request($carId, $email);
        $successUrl = site_url('/checkout/success?req=' . urlencode($req['request_id']));
        $cancelUrl = site_url('/car.php?id=' . urlencode($carId));
        $session = create_checkout_session($req['request_id'], $successUrl, $cancelUrl);
        json([
            'request_id' => $req['request_id'],
            'amount_czk' => $req['amount_czk'],
            'currency' => $req['currency'],
            'provider' => $session['provider'],
            'checkout_url' => $session['checkout_url'],
        ]);
    } catch (Throwable $e) {
        json(['error' => $e->getMessage()], 400);
    }
}

function api_webhook(): void
{
    $rawPayload = file_get_contents('php://input');
    $event = json_decode($rawPayload, true);
    if (!$event || !isset($event['type'])) {
        json(['error' => 'Invalid webhook event payload'], 400);
        return;
    }

    if ($event['type'] === 'checkout.session.completed') {
        $session = $event['data']['object'] ?? [];
        $requestId = $session['client_reference_id'] ?? ($session['metadata']['request_id'] ?? null);
        $eventId = $event['id'] ?? ('evt_' . bin2hex(random_bytes(10)));
        $amountCzk = isset($session['amount_total']) ? (int)round($session['amount_total'] / 100) : get_report_price_czk();

        if ($requestId) {
            try {
                $report = fulfill_payment($requestId, 'stripe', $session['id'] ?? null, $eventId, $amountCzk, $event);
                json(['status' => 'fulfilled', 'report_id' => $report['id']]);
                return;
            } catch (Throwable $e) {
                json(['error' => $e->getMessage()], 500);
                return;
            }
        }
    }

    json(['status' => 'ignored', 'event_type' => $event['type']]);
}

function api_report(string $token): void
{
    if (!$token) {
        json(['error' => 'token required'], 400);
        return;
    }
    $report = get_report_by_token($token);
    if (!$report) {
        json(['error' => 'Report not found or token invalid'], 404);
        return;
    }
    json($report);
}

function page_openspecs(): void
{
    $index = openspec_index();
    $title = 'OpenSpec — specs & changes';
    require __DIR__ . '/views/openspecs.php';
}

function page_health(): void
{
    try {
        $db = seed_and_get_db();
        $count = $db->query('SELECT COUNT(*) FROM cars')->fetchColumn();
        $lastScrape = last_scrape_at();
        json([
            'status' => 'ok',
            'data_state' => 'demo_seeded',
            'cars' => (int) $count,
            'available_now' => feed_freshness()['available_now'],
            'coverage' => inventory_coverage(),
            'last_scrape_at' => $lastScrape,
            'database' => 'sqlite',
        ]);
    } catch (Throwable $e) {
        json(['status' => 'error', 'reason' => $e->getMessage()], 503);
    }
}

function get_analytics_data(): array
{
    $db = seed_and_get_db();

    // Market overview
    $totalCars = (int) $db->query('SELECT COUNT(*) FROM cars')->fetchColumn();
    $avgPrice = (int) $db->query('SELECT ROUND(AVG(price_czk)) FROM cars')->fetchColumn();
    $avgLongevity = (int) $db->query('SELECT ROUND(AVG(longevity_score)) FROM cars')->fetchColumn();
    $totalMakes = (int) $db->query('SELECT COUNT(DISTINCT make) FROM cars')->fetchColumn();
    $lastScrape = last_scrape_at();
    $newestListing = $db->query('SELECT MAX(scraped_at) FROM cars')->fetchColumn();
    $oldestListing = $db->query('SELECT MIN(scraped_at) FROM cars')->fetchColumn();

    // Price by make
    $priceByMake = $db->query('
        SELECT make, ROUND(AVG(price_czk)) as avg_price, COUNT(*) as count
        FROM cars GROUP BY make ORDER BY avg_price DESC
    ')->fetchAll();

    // Common repairs
    $commonRepairs = $db->query('
        SELECT ri.part, COUNT(*) as frequency, ROUND(AVG(ri.cost_czk)) as avg_cost
        FROM repair_items ri
        GROUP BY ri.part ORDER BY frequency DESC LIMIT 10
    ')->fetchAll();

    // Longevity by make
    $longevityByMake = $db->query('
        SELECT make, ROUND(AVG(longevity_score)) as avg_longevity, COUNT(*) as count,
               ROUND(AVG(price_czk)) as avg_price
        FROM cars GROUP BY make ORDER BY avg_longevity DESC
    ')->fetchAll();

    // Best value picks
    $bestValue = $db->query('
        SELECT id, make, model, year, price_czk, longevity_score,
               ROUND(longevity_score / (price_czk / 100000.0), 2) as value_score
        FROM cars WHERE price_czk > 0
        ORDER BY value_score DESC LIMIT 10
    ')->fetchAll();

    return [
        'overview' => [
            'total_cars' => $totalCars,
            'avg_price_czk' => $avgPrice,
            'avg_longevity' => $avgLongevity,
            'total_makes' => $totalMakes,
            'last_scrape_at' => $lastScrape,
            'newest_listing_at' => $newestListing,
            'oldest_listing_at' => $oldestListing,
        ],
        'price_by_make' => $priceByMake,
        'common_repairs' => $commonRepairs,
        'longevity_by_make' => $longevityByMake,
        'best_value' => $bestValue,
    ];
}

function api_analytics(): void
{
    json(get_analytics_data());
}

function api_repair_items(string $carId): void
{
    if (!$carId) {
        json(['error' => 'car_id required'], 400);
        return;
    }
    $db = seed_and_get_db();
    $stmt = $db->prepare('SELECT * FROM repair_items WHERE car_id = ? ORDER BY trigger_km ASC');
    $stmt->execute([$carId]);
    $items = $stmt->fetchAll();
    json([
        'car_id' => $carId,
        'count' => count($items),
        'items' => array_map(function ($ri) {
            return [
                'part' => $ri['part'],
                'category' => $ri['category'],
                'trigger_km' => (int) $ri['trigger_km'],
                'cost_czk' => (int) $ri['cost_czk'],
                'labor_hours' => $ri['labor_hours'] ? (float) $ri['labor_hours'] : null,
                'difficulty' => $ri['difficulty'],
                'source_urls' => $ri['source_urls'] ? json_decode($ri['source_urls'], true) : [],
                'cost_trend' => $ri['cost_trend'],
                'aftermarket_cost_czk' => $ri['aftermarket_cost_czk'],
                'used_cost_czk' => $ri['used_cost_czk'],
            ];
        }, $items),
    ]);
}

function page_analytics(): void
{
    $data = get_analytics_data();
    $title = 'Market Analytics — Timeless';
    require __DIR__ . '/views/analytics.php';
}
