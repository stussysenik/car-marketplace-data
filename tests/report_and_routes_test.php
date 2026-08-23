<?php
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/CarService.php';
require_once __DIR__ . '/../src/ReportService.php';

function assert_true(bool $condition, string $msg): void
{
    if (!$condition) {
        throw new RuntimeException("Assertion failed: {$msg}");
    }
}

echo "Running Timeless test suite...\n";

// 1. Database seed & load cars
$cars = load_cars();
assert_true(count($cars) > 0, "Cars loaded from SQLite database (" . count($cars) . " found)");
$firstCar = $cars[0];

// 2. Report request creation
$email = "test.buyer@example.com";
$req = create_report_request($firstCar['id'], $email);
assert_true(!empty($req['request_id']), "Report request created with ID {$req['request_id']}");
assert_true($req['amount_czk'] === 299, "Report price matches 299 CZK fixed SKU");

// 3. Checkout session creation (Sandbox mode)
$session = create_checkout_session($req['request_id'], "http://localhost:8080/checkout/success", "http://localhost:8080/checkout/cancel");
assert_true(!empty($session['checkout_url']), "Checkout URL generated: {$session['checkout_url']}");
assert_true($session['provider'] === 'sandbox', "Default provider is sandbox when Stripe keys unset");

// 4. Payment fulfilment & report snapshot generation
$eventId = "evt_test_" . bin2hex(random_bytes(8));
$report = fulfill_payment($req['request_id'], 'sandbox', $session['session_id'], $eventId, 299, ['test' => true]);
assert_true(!empty($report['access_token']), "64-char high-entropy access token generated");
assert_true(!empty($report['snapshot']), "Immutable snapshot created");
assert_true($report['snapshot']['car']['id'] === $firstCar['id'], "Snapshot preserves car identity");
assert_true(isset($report['snapshot']['projection']['total_remaining_czk']), "Snapshot contains deterministic cost projection");

// 5. Idempotency test (replaying same payment event)
$replayed = fulfill_payment($req['request_id'], 'sandbox', $session['session_id'], $eventId, 299, ['test' => true]);
assert_true($replayed['id'] === $report['id'], "Payment webhook is strictly idempotent (no duplicate report)");
assert_true($replayed['access_token'] === $report['access_token'], "Same token preserved on replay");

// 6. Token retrieval test
$retrieved = get_report_by_token($report['access_token']);
assert_true($retrieved !== null, "Report retrieved successfully by access token");
assert_true($retrieved['snapshot']['request']['email'] === $email, "Snapshot email matches request");

// 7. Invalid token test
$invalid = get_report_by_token("non_existent_token_0000000000000000000000");
assert_true($invalid === null, "Invalid token returns null");

echo "All Report & Payment tests passed! ✓\n";
