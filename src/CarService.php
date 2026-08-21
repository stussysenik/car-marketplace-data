<?php
/**
 * Deterministic car-intelligence core.
 *
 * Data-oriented: pure functions over an immutable car array. No hidden state,
 * no DB, no mutation. Every answer is a function of (cars, params).
 *
 * Now backed by SQLite. CarService::load_cars() returns the same array shape
 * as the original JSON-backed implementation — all filter/sort/project/similar
 * functions are unchanged.
 *
 * NOT PROVEN: repair costs are researched estimates; longevity is model-derived
 * from known reliability, not per-VIN history. See PRODUCT.php.
 */

function score_color(int $s): string
{
    if ($s >= 85) return 'var(--success)';
    if ($s >= 70) return 'var(--warning)';
    return 'var(--danger)';
}

/**
 * Haversine distance in km between two lat/lng points.
 */
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $R = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function load_cars(?string $path = null): array
{
    // Use SQLite database
    $db = seed_and_get_db();
    $rows = $db->query('SELECT * FROM cars')->fetchAll();

    $cars = [];
    foreach ($rows as $r) {
        $car = [
            'id' => $r['id'],
            'make' => $r['make'],
            'model' => $r['model'],
            'trim' => $r['trim'],
            'year' => (int) $r['year'],
            'mileage_km' => (int) $r['mileage_km'],
            'price_czk' => (int) $r['price_czk'],
            'fuel' => $r['fuel'],
            'transmission' => $r['transmission'],
            'body_type' => $r['body_type'],
            'image_url' => $r['image_url'],
            'longevity_score' => (int) $r['longevity_score'],
            'avg_annual_repair_czk' => (int) $r['avg_annual_repair_czk'],
            'timeless' => (bool) $r['timeless'],
            'timeless_note' => $r['timeless_note'],
            'scraped_at' => $r['scraped_at'],
            'source_url' => $r['source_url'],
            'source_name' => $r['source_name'],
            'lat' => $r['lat'] !== null ? (float) $r['lat'] : null,
            'lng' => $r['lng'] !== null ? (float) $r['lng'] : null,
        ];

        // Load repair items
        $stmt = $db->prepare('SELECT * FROM repair_items WHERE car_id = ? ORDER BY trigger_km ASC');
        $stmt->execute([$r['id']]);
        $car['common_failures'] = array_map(function ($ri) {
            return [
                'part' => $ri['part'],
                'category' => $ri['category'],
                'trigger_km' => (int) $ri['trigger_km'],
                'cost_czk' => (int) $ri['cost_czk'],
                'labor_hours' => $ri['labor_hours'] ? (float) $ri['labor_hours'] : null,
                'difficulty' => $ri['difficulty'],
                'source_urls' => $ri['source_urls'] ? json_decode($ri['source_urls'], true) : [],
                'cost_trend' => $ri['cost_trend'],
                'aftermarket_cost_czk' => $ri['aftermarket_cost_czk'] ? (int) $ri['aftermarket_cost_czk'] : null,
                'used_cost_czk' => $ri['used_cost_czk'] ? (int) $ri['used_cost_czk'] : null,
            ];
        }, $stmt->fetchAll());

        // Load market stats for this make/model/year
        $stmt = $db->prepare('SELECT * FROM market_stats WHERE make = ? AND model = ? AND year = ? LIMIT 1');
        $stmt->execute([$r['make'], $r['model'], $r['year']]);
        $ms = $stmt->fetch();
        $car['market'] = $ms ? [
            'avg_price_czk' => (int) $ms['avg_price_czk'],
            'min_price_czk' => (int) $ms['min_price_czk'],
            'max_price_czk' => (int) $ms['max_price_czk'],
            'total_listings' => (int) $ms['total_listings'],
            'price_vs_market_pct' => $ms['avg_price_czk'] > 0
                ? round((($r['price_czk'] - $ms['avg_price_czk']) / $ms['avg_price_czk']) * 100)
                : 0,
        ] : null;

        $cars[] = $car;
    }

    return $cars;
}

function seed_and_get_db(): PDO
{
    require_once __DIR__ . '/Database.php';
    seed_from_json();
    return db();
}

function find_car(array $cars, string $id): ?array
{
    foreach ($cars as $c) {
        if ($c['id'] === $id) {
            return $c;
        }
    }
    return null;
}

/**
 * Filter cars. Unknown/unsupported keys are ignored — adding a filter is a
 * data change, not a code change.
 */
function filter_cars(array $cars, array $f): array
{
    $min_longevity    = isset($f['min_longevity']) ? (int) $f['min_longevity'] : 0;
    $max_price       = isset($f['max_price']) ? (int) $f['max_price'] : PHP_INT_MAX;
    $makes           = isset($f['make']) && $f['make'] !== '' ? array_map('trim', explode(',', $f['make'])) : [];
    $transmissions   = isset($f['transmission']) && $f['transmission'] !== '' ? array_map('trim', explode(',', $f['transmission'])) : [];
    $fuels           = isset($f['fuel']) && $f['fuel'] !== '' ? array_map('trim', explode(',', $f['fuel'])) : [];
    $timeless_only   = isset($f['timeless']) && $f['timeless'] === '1';
    $user_lat        = isset($f['lat']) && $f['lat'] !== '' ? (float) $f['lat'] : null;
    $user_lng        = isset($f['lng']) && $f['lng'] !== '' ? (float) $f['lng'] : null;
    $max_dist_km     = isset($f['max_dist_km']) && $f['max_dist_km'] !== '' ? (float) $f['max_dist_km'] : null;

    // Pre-compute distance for each car (persists on the array element)
    if ($user_lat !== null && $user_lng !== null) {
        foreach ($cars as $i => $c) {
            if (($c['lat'] ?? null) !== null && ($c['lng'] ?? null) !== null) {
                $cars[$i]['_distance_km'] = round(haversine_km($user_lat, $user_lng, $c['lat'], $c['lng']), 1);
            }
        }
    }

    return array_values(array_filter($cars, function ($c) use ($min_longevity, $max_price, $makes, $transmissions, $fuels, $timeless_only, $max_dist_km) {
        if (($c['longevity_score'] ?? 0) < $min_longevity) return false;
        if (($c['price_czk'] ?? 0) > $max_price) return false;
        if ($makes && !in_array($c['make'], $makes)) return false;
        if ($transmissions && !in_array($c['transmission'], $transmissions)) return false;
        if ($fuels && !in_array($c['fuel'], $fuels)) return false;
        if ($timeless_only && !($c['timeless'] ?? false)) return false;
        if ($max_dist_km !== null && ($c['_distance_km'] ?? PHP_INT_MAX) > $max_dist_km) return false;
        return true;
    }));
}

function sort_cars(array $cars, string $by, string $dir = 'asc'): array
{
    $cmp = $dir === 'desc' ? -1 : 1;
    $key = match ($by) {
        'price'      => 'price_czk',
        'longevity'  => 'longevity_score',
        'repair'     => 'avg_annual_repair_czk',
        'year'       => 'year',
        'value'      => '_value_score',
        'newest'     => 'scraped_at',
        'distance'   => '_distance_km',
        default      => 'longevity_score',
    };

    // Pre-compute value score if needed
    if ($key === '_value_score') {
        foreach ($cars as &$c) {
            $c['_value_score'] = $c['price_czk'] > 0
                ? $c['longevity_score'] / ($c['price_czk'] / 100000)
                : 0;
        }
        unset($c);
    }

    usort($cars, fn($a, $b) => (($a[$key] ?? PHP_INT_MAX) <=> ($b[$key] ?? PHP_INT_MAX)) * $cmp);
    return $cars;
}

/**
 * Project ownership costs from the car's current mileage to 200,000 km.
 *
 * Returns a year-by-year schedule of expected failures + their cost, plus the
 * total remaining cost to 200k. Deterministic: a pure function of
 * (car, annual_km, target_km).
 */
function project_to_target(array $car, int $annual_km = 15000, int $target_km = 200000): array
{
    $current = $car['mileage_km'];
    $schedule = [];
    $total = 0;

    foreach ($car['common_failures'] as $f) {
        $trigger = $f['trigger_km'];
        if ($trigger <= $current) continue;
        if ($trigger > $target_km) continue;
        $years_until = round(($trigger - $current) / $annual_km, 1);
        $year_num = (int) ceil($years_until);
        $schedule[] = [
            'part'        => $f['part'],
            'category'    => $f['category'] ?? 'other',
            'trigger_km'  => $trigger,
            'cost_czk'    => $f['cost_czk'],
            'labor_hours' => $f['labor_hours'] ?? null,
            'difficulty'  => $f['difficulty'] ?? 'shop',
            'source_urls' => $f['source_urls'] ?? [],
            'cost_trend'  => $f['cost_trend'] ?? null,
            'aftermarket_cost_czk' => $f['aftermarket_cost_czk'] ?? null,
            'used_cost_czk' => $f['used_cost_czk'] ?? null,
            'in_years'    => $years_until,
            'year'        => $year_num,
        ];
        $total += $f['cost_czk'];
    }

    $by_year = [];
    foreach ($schedule as $s) {
        $by_year[$s['year']]['year'] = $s['year'];
        $by_year[$s['year']]['items'][] = $s;
        $by_year[$s['year']]['year_total_czk'] = ($by_year[$s['year']]['year_total_czk'] ?? 0) + $s['cost_czk'];
    }
    ksort($by_year);

    return [
        'annual_km'            => $annual_km,
        'target_km'            => $target_km,
        'current_km'           => $current,
        'km_remaining'         => max(0, $target_km - $current),
        'years_to_target'      => round(max(0, $target_km - $current) / $annual_km, 1),
        'total_remaining_czk'  => $total,
        'schedule'             => $schedule,
        'by_year'              => array_values($by_year),
    ];
}

/**
 * Similarity = closeness of the repair-profile vector, not the badge.
 *
 * Two cars are "similar" when they cost about the same to own and break in
 * similar ways — a cheap-to-own Škoda and a cheap-to-own Toyota are closer
 * purchases than two Škodas where one is a money pit.
 */
function similar_cars(array $cars, string $id, int $limit = 4): array
{
    $origin = find_car($cars, $id);
    if (!$origin) return [];

    $scored = [];
    foreach ($cars as $c) {
        if ($c['id'] === $id) continue;

        // Core: cost-to-own similarity
        $cost_diff   = abs(($c['avg_annual_repair_czk'] ?? 0) - ($origin['avg_annual_repair_czk'] ?? 0));
        $long_diff   = abs(($c['longevity_score'] ?? 0) - ($origin['longevity_score'] ?? 0));
        $trans_match = ($c['transmission'] === $origin['transmission']) ? 0 : 15;
        $fuel_match  = ($c['fuel'] === $origin['fuel']) ? 0 : 10;

        // Price tier: cars within 30% of each other's price are closer
        $price_ratio = $origin['price_czk'] > 0
            ? abs($c['price_czk'] - $origin['price_czk']) / $origin['price_czk']
            : 1;
        $price_match = $price_ratio < 0.3 ? 0 : ($price_ratio < 0.6 ? 10 : 25);

        // Body type
        $body_match = ($c['body_type'] ?? null) === ($origin['body_type'] ?? null) ? 0 : 8;

        // Geolocation: nearby cars score closer (only if both have coords)
        $geo_match = 0;
        if (($origin['lat'] ?? null) !== null && ($origin['lng'] !== null)
            && ($c['lat'] ?? null) !== null && ($c['lng'] ?? null) !== null) {
            $dist = haversine_km($origin['lat'], $origin['lng'], $c['lat'], $c['lng']);
            $geo_match = min($dist * 2, 30); // cap at 30 pts
        }

        $score = ($cost_diff / 1000) * 2 + $long_diff + $trans_match + $fuel_match + $price_match + $body_match + $geo_match;

        $scored[] = ['car' => $c, 'score' => round($score, 1), 'breakdown' => [
            'cost_proximity' => round(($cost_diff / 1000) * 2, 1),
            'longevity'      => $long_diff,
            'transmission'   => $trans_match,
            'fuel'           => $fuel_match,
            'price_tier'     => $price_match,
            'body'           => $body_match,
            'geo'            => round($geo_match, 1),
        ]];
    }

    usort($scored, fn($a, $b) => $a['score'] <=> $b['score']);
    return array_slice($scored, 0, $limit);
}

/** Unique dimension values for filter dropdowns — derived from the data. */
function car_facets(array $cars): array
{
    $pluck = fn($key) => array_values(array_unique(array_map(fn($c) => $c[$key], $cars)));
    $makes = $pluck('make');
    sort($makes);
    return [
        'makes'         => $makes,
        'transmissions' => array_values(array_unique(array_map(fn($c) => $c['transmission'], $cars))),
        'fuels'         => array_values(array_unique(array_map(fn($c) => $c['fuel'], $cars))),
        'body_types'    => array_values(array_unique(array_filter(array_map(fn($c) => $c['body_type'] ?? null, $cars)))),
        'max_price'     => max(array_map(fn($c) => $c['price_czk'], $cars)),
        'min_longevity' => min(array_map(fn($c) => $c['longevity_score'], $cars)),
        'max_longevity' => max(array_map(fn($c) => $c['longevity_score'], $cars)),
    ];
}

/**
 * Compute market stats for all make/model/year bands in the database.
 * Replaces existing stats. Called after each successful scrape.
 */
function recompute_market_stats(): void
{
    $db = seed_and_get_db();
    $db->exec('DELETE FROM market_stats');

    $rows = $db->query('
        SELECT make, model, year,
               ROUND(AVG(price_czk)) as avg_price,
               MIN(price_czk) as min_price,
               MAX(price_czk) as max_price,
               COUNT(*) as total
        FROM cars
        GROUP BY make, model, year
    ')->fetchAll();

    $stmt = $db->prepare('INSERT INTO market_stats (make, model, year, avg_price_czk, min_price_czk, max_price_czk, total_listings, computed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');

    $now = date('c');
    foreach ($rows as $r) {
        $stmt->execute([
            $r['make'], $r['model'], $r['year'],
            (int) $r['avg_price'], (int) $r['min_price'], (int) $r['max_price'],
            (int) $r['total'], $now,
        ]);
    }
}

/**
 * Get the timestamp of the most recent successful scrape.
 */
function last_scrape_at(): ?string
{
    $db = seed_and_get_db();
    $row = $db->query("SELECT finished_at FROM scrape_log WHERE status = 'success' ORDER BY finished_at DESC LIMIT 1")->fetch();
    return $row ? $row['finished_at'] : null;
}
