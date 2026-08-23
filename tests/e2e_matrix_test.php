<?php
/**
 * tests/e2e_matrix_test.php — Real HTTP server integration matrix test.
 */

$port = 8999;
$host = "127.0.0.1:{$port}";

// Start built-in webserver
$cmd = sprintf("php -S %s router.php > /dev/null 2>&1 & echo $!", $host);
$pid = trim(shell_exec($cmd));
usleep(250000); // 250ms for server startup

register_shutdown_function(function() use ($pid) {
    if ($pid) {
        shell_exec("kill {$pid} 2>/dev/null");
    }
});

function http_get(string $path): array
{
    global $host;
    $url = "http://{$host}" . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => (string)$body];
}

function http_post(string $path, array $data): array
{
    global $host;
    $url = "http://{$host}" . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => (string)$body];
}

echo "Testing complete routing & UI matrix via real HTTP server...\n";

function assert_route(string $uri, int $expectedCode = 200, ?string $contains = null): void
{
    $res = http_get($uri);
    if ($res['code'] !== $expectedCode) {
        throw new RuntimeException("Route {$uri} returned HTTP {$res['code']}, expected {$expectedCode}. Output: " . substr($res['body'], 0, 200));
    }
    if ($contains !== null && !str_contains($res['body'], $contains)) {
        throw new RuntimeException("Route {$uri} body does not contain expected substring '{$contains}'. Output: " . substr($res['body'], 0, 200));
    }
    echo "  ✓ GET {$uri} (HTTP {$res['code']})\n";
}

// 1. Core HTML views
assert_route('/', 200, 'Buy the car, not the repair bill');
assert_route('/analytics', 200, 'analytics');
assert_route('/methodology', 200, 'Calculation Methodology');
assert_route('/terms', 200, 'Terms of Service');
assert_route('/privacy', 200, 'Privacy Policy');
assert_route('/faq', 200, 'Frequently Asked Questions');
assert_route('/robots.txt', 200, 'User-agent');
assert_route('/sitemap.xml', 200, 'urlset');
assert_route('/openspecs', 200, 'OpenSpec');

// 2. Car detail with Buyer Decision Report CTA
require_once __DIR__ . '/../src/CarService.php';
require_once __DIR__ . '/../src/ReportService.php';
$cars = load_cars();
$carId = $cars[0]['id'];
assert_route('/car.php?id=' . urlencode($carId), 200, 'Get the Official Buyer Decision Report');

// 3. JSON API Endpoints
assert_route('/health', 200, '"status": "ok"');
assert_route('/api/cars', 200, '"cars"');
assert_route('/api/car.php?id=' . urlencode($carId), 200, '"projection"');
assert_route('/api/analytics', 200, '"overview"');
assert_route('/api/repair-items?car_id=' . urlencode($carId), 200, '"items"');
assert_route('/api/openspecs', 200, '"specs"');

// 4. Complete End-to-End Paid Report Lifecycle
echo "\nTesting End-to-End Report Purchase & View...\n";
$req = create_report_request($carId, "e2e.tester@example.com");
$requestId = $req['request_id'];

// A. Sandbox checkout page
assert_route('/checkout/sandbox?req=' . urlencode($requestId), 200, 'Order Summary');

// B. Confirm sandbox payment via HTTP POST
$confirmRes = http_post('/checkout/sandbox/confirm', ['req' => $requestId, 'session_id' => 'cs_e2e_test']);
if ($confirmRes['code'] !== 302) {
    throw new RuntimeException("Expected redirect 302 from sandbox confirm, got {$confirmRes['code']}");
}
echo "  ✓ POST /checkout/sandbox/confirm (HTTP 302 Redirect)\n";

// C. Verify report success page
assert_route('/checkout/success?req=' . urlencode($requestId), 200, 'Payment Confirmed');

// D. Load generated report token
$report = get_report_by_request_id($requestId);
if (!$report) {
    throw new RuntimeException("Report not found for request {$requestId}");
}

// E. HTML Decision Report View
assert_route('/report?token=' . urlencode($report['access_token']), 200, 'OFFICIAL DECISION REPORT');

// F. JSON Decision Report Endpoint
assert_route('/api/report?token=' . urlencode($report['access_token']), 200, '"snapshot"');

// 5. 404 error handling
assert_route('/report?token=invalid_token_test_1234567890', 404, 'Report Not Found');
assert_route('/api/non_existent_endpoint', 404, 'API endpoint not found');

echo "\nAll 20+ routes in the E2E matrix passed with 100% success! ✓\n";
