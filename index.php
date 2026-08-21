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

require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/CarService.php';
require __DIR__ . '/src/OpenspecService.php';

// Seed from JSON on first boot
seed_from_json();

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

// --- Health -----------------------------------------------------------

if ($route === 'health') {
    page_health();
    exit;
}

// --- OpenSpec API ----------------------------------------------------

if (str_starts_with($path, '/api/openspecs')) {
    openspec_api_index();
    exit;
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
    if ($res === 'analytics' || $res === 'analytics/') {
        api_analytics();
        exit;
    }
    if (str_starts_with($res, 'repair-items')) {
        api_repair_items($_GET['car_id'] ?? '');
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

if ($route === 'openspecs' || $route === 'openspec') {
    page_openspecs();
    exit;
}

if ($route === 'analytics' || $route === 'analytics.php') {
    page_analytics();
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
    if (isset($_GET['lat']) && $_GET['lat'] !== '') $f['lat'] = $_GET['lat'];
    if (isset($_GET['lng']) && $_GET['lng'] !== '') $f['lng'] = $_GET['lng'];
    if (isset($_GET['max_dist_km']) && $_GET['max_dist_km'] !== '') $f['max_dist_km'] = $_GET['max_dist_km'];
    return $f;
}

function get_sorted_filtered_cars(): array
{
    $f = filters_from_request();
    $sort = $_GET['sort'] ?? 'longevity';
    $dir = in_array($sort, ['price_asc']) ? 'asc' : 'desc';
    $sortBy = match ($sort) {
        'price_asc', 'price_desc' => 'price',
        'distance' => 'distance',
        'value' => 'value',
        'newest' => 'newest',
        default => 'longevity',
    };
    return sort_cars(filter_cars(load_cars(), $f), $sortBy, $dir);
}

function api_list(): void
{
    $cars = get_sorted_filtered_cars();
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
        'body_type' => $c['body_type'] ?? null,
        'image_url' => $c['image_url'] ?? null,
        'timeless' => $c['timeless'] ?? false,
        'longevity_score' => $c['longevity_score'],
        'avg_annual_repair_czk' => $c['avg_annual_repair_czk'],
        'common_failures' => $c['common_failures'],
        'market' => $c['market'] ?? null,
        'scraped_at' => $c['scraped_at'] ?? null,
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
        'car'       => api_car_summary($car),
        'projection' => project_to_target($car, $annual_km),
        'similar'   => array_map(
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

/**
 * Minimal markdown → HTML. Covers headings, lists, code, bold, inline code,
 * links, blockquotes, horizontal rules. Good enough for OpenSpec artifacts.
 */
function markdown_html(string $md): string
{
    $lines = explode("\n", $md);
    $html = '';
    $inList = false;

    foreach ($lines as $line) {
        $trimmed = trim($line);

        // empty line closes a list
        if ($trimmed === '') {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            continue;
        }

        // horizontal rule
        if (preg_match('/^---+$/', $trimmed)) {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            $html .= '<hr style="border:none;border-top:1px solid var(--border);margin:var(--space-4) 0">';
            continue;
        }

        // headings
        if (preg_match('/^(#{1,6})\s+(.+)$/', $trimmed, $m)) {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            $level = strlen($m[1]);
            $text = htmlspecialchars($m[2]);
            $tag = 'h' . $level;
            $class = $level <= 2 ? 'fw6 u-mt-4 u-mb-2' : 'fw5 u-mt-3 u-mb-2';
            $html .= "<{$tag} class=\"{$class}\">{$text}</{$tag}>";
            continue;
        }

        // blockquote
        if (preg_match('/^>\s?(.+)$/', $trimmed, $m)) {
            if ($inList) { $html .= '</ul>'; $inList = false; }
            $html .= '<blockquote class="surface--callout text-secondary u-mb-3">' . inline($m[1]) . '</blockquote>';
            continue;
        }

        // checkbox list item (tasks)
        if (preg_match('/^- \[([ x])\]\s+(.+)$/', $trimmed, $m)) {
            if (!$inList) { $html .= '<ul style="list-style:none;padding:0;margin:var(--space-2) 0">'; $inList = true; }
            $checked = $m[1] === 'x';
            $icon = $checked ? '☑' : '☐';
            $style = $checked ? 'color:var(--text-tertiary);text-decoration:line-through;padding:4px 0;' : 'color:var(--text);padding:4px 0;';
            $html .= "<li style=\"{$style}\"><span style=\"margin-right:var(--space-2)\">{$icon}</span>" . inline($m[2]) . '</li>';
            continue;
        }

        // unordered list item
        if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m)) {
            if (!$inList) { $html .= '<ul style="list-style:disc;padding-left:var(--space-4);margin:var(--space-2) 0">'; $inList = true; }
            $html .= '<li style="color:var(--text);padding:2px 0">' . inline($m[1]) . '</li>';
            continue;
        }

        // ordered list
        if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m)) {
            if (!$inList) { $html .= '<ol style="padding-left:var(--space-4);margin:var(--space-2) 0">'; $inList = true; }
            $html .= '<li style="color:var(--text);padding:2px 0">' . inline($m[1]) . '</li>';
            continue;
        }

        // code block marker — just render as-is for simplicity
        if (strncmp($trimmed, '```', 3) === 0) {
            continue; // skip fence lines
        }

        // paragraph
        if ($inList) { $html .= '</ul>'; $inList = false; }
        $html .= '<p class="u-mb-2 text-secondary">' . inline($line) . '</p>';
    }
    if ($inList) $html .= '</ul>';

    return $html;
}

/** Inline markdown: bold, inline code, links. */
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

// --- pages ------------------------------------------------------------

function page_home(): void
{
    $cars = get_sorted_filtered_cars();
    if (isset($_SERVER['HTTP_HX_REQUEST']) || isset($_GET['partial'])) {
        echo render_feed_results($cars);
        return;
    }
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
            'cars' => (int) $count,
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
