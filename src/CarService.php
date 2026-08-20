<?php
/**
 * Deterministic car-intelligence core.
 *
 * Data-oriented: pure functions over an immutable car array. No hidden state,
 * no DB, no mutation. Every answer is a function of (cars, params).
 *
 * NOT PROVEN: repair costs are researched estimates; longevity is model-derived
 * from known reliability, not per-VIN history. See PRODUCT.md.
 */

function load_cars(string $path = __DIR__ . '/../data/cars.json'): array
{
    $raw = file_get_contents($path);
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['cars'])) {
        return [];
    }
    return $data['cars'];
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

    return array_values(array_filter($cars, function ($c) use ($min_longevity, $max_price, $makes, $transmissions, $fuels, $timeless_only) {
        if (($c['longevity_score'] ?? 0) < $min_longevity) return false;
        if (($c['price_czk'] ?? 0) > $max_price) return false;
        if ($makes && !in_array($c['make'], $makes)) return false;
        if ($transmissions && !in_array($c['transmission'], $transmissions)) return false;
        if ($fuels && !in_array($c['fuel'], $fuels)) return false;
        if ($timeless_only && !($c['timeless'] ?? false)) return false;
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
        default      => 'longevity_score',
    };
    usort($cars, fn($a, $b) => (($a[$key] ?? 0) <=> ($b[$key] ?? 0)) * $cmp);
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
        if ($trigger <= $current) continue;        // already due / done
        if ($trigger > $target_km) continue;        // past our horizon
        $years_until = round(($trigger - $current) / $annual_km, 1);
        $year_num = (int) ceil($years_until);
        $schedule[] = [
            'part'        => $f['part'],
            'trigger_km'  => $trigger,
            'cost_czk'    => $f['cost_czk'],
            'in_years'    => $years_until,
            'year'        => $year_num,
        ];
        $total += $f['cost_czk'];
    }

    // Bucket by year for a clean timeline.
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

        $cost_diff    = abs(($c['avg_annual_repair_czk'] ?? 0) - ($origin['avg_annual_repair_czk'] ?? 0));
        $long_diff    = abs(($c['longevity_score'] ?? 0) - ($origin['longevity_score'] ?? 0));
        $trans_match  = ($c['transmission'] === $origin['transmission']) ? 0 : 15;
        $fuel_match   = ($c['fuel'] === $origin['fuel']) ? 0 : 10;

        // Lower = more similar. Cost proximity dominates.
        $score = ($cost_diff / 1000) * 2 + $long_diff + $trans_match + $fuel_match;

        $scored[] = ['car' => $c, 'score' => round($score, 1)];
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
        'max_price'     => max(array_map(fn($c) => $c['price_czk'], $cars)),
        'min_longevity' => min(array_map(fn($c) => $c['longevity_score'], $cars)),
        'max_longevity' => max(array_map(fn($c) => $c['longevity_score'], $cars)),
    ];
}
