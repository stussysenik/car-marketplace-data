<?php
/**
 * Front controller. One entry point: routes to a page or a JSON API.
 *
 *   /                     → home (listing + filters)
 *   /car.php?id=          → car detail
 *   /api/cars             → JSON list (respects same filters as UI)
 *   /api/car.php?id=      → JSON single car + projection + similar
 *
 * The viewer consumes the same API — the API is the product.
 */

require __DIR__ . '/src/CarService.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$route = basename($path);

// --- JSON API ---------------------------------------------------------

if ($route === 'api') {
    // /api/cars
    $sub = basename(dirname($path));
    if ($sub === 'cars') {
        api_list();
        exit;
    }
}

if ($route === 'api-car.php' || $route === 'car.php') {
    $dir = basename(dirname($path));
    // handle /api/car.php
}

// Detect /api/*
if (str_starts_with($path, '/api/')) {
    $res = substr($path, 5); // after /api/
    if ($res === 'cars' || $res === 'cars/') {
        api_list();
        exit;
    }
    if (str_starts_with($res, 'car')) {
        api_one($_GET['id'] ?? '');
        exit;
    }
    json(['error' => 'not found'], 404);
    exit;
}

// --- HTML pages -------------------------------------------------------

if ($route === 'car.php' || $route === 'car') {
    page_car($_GET['id'] ?? '');
    exit;
}

page_home();

// --- controllers ------------------------------------------------------

function filters_from_request(): array
{
    $f = [];
    if (isset($_GET['min_longevity']) && $_GET['min_longevity'] !== '') $f['min_longevity'] = $_GET['min_longevity'];
    if (isset($_GET['max_price']) && $_GET['max_price'] !== '') $f['max_price'] = $_GET['max_price'];
    if (isset($_GET['make']) && $_GET['make'] !== '') $f['make'] = $_GET['make'];
    if (isset($_GET['transmission']) && $_GET['transmission'] !== '') $f['transmission'] = $_GET['transmission'];
    if (isset($_GET['fuel']) && $_GET['fuel'] !== '') $f['fuel'] = $_GET['fuel'];
    if (isset($_GET['timeless'])) $f['timeless'] = $_GET['timeless'];
    return $f;
}

function api_list(): void
{
    $cars = sort_cars(filter_cars(load_cars(), filters_from_request()), 'longevity', 'desc');
    json([
        'count' => count($cars),
        'cars'  => array_map('api_car_summary', $cars),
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
        'timeless' => $c['timeless'] ?? false,
        'longevity_score' => $c['longevity_score'],
        'avg_annual_repair_czk' => $c['avg_annual_repair_czk'],
        'common_failures' => $c['common_failures'],
        'timeless_note' => $c['timeless_note'] ?? null,
        'url' => '/car.php?id=' . urlencode($c['id']),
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
        'car'       => api_car_summary($car),
        'projection' => project_to_target($car, $annual_km),
        'similar'   => array_map(
            fn($s) => ['score' => $s['score'], 'car' => api_car_summary($s['car'])],
            similar_cars($cars, $id)
        ),
    ]);
}

function json(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

// --- pages ------------------------------------------------------------

function page_home(): void
{
    $cars = sort_cars(filter_cars(load_cars(), filters_from_request()), 'longevity', 'desc');
    $facets = car_facets(load_cars());
    $f = filters_from_request();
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
    require __DIR__ . '/views/car.php';
}
