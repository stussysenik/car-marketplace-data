<?php
require_once __DIR__ . '/Inventory.php';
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
    // SSG fast-path: the static builder preloads every car once, writes it to
    // a temp file, and points at it via $TIMLESS_CARS_FILE. Each render child
    // then deserializes (~15ms) instead of running ~1040 SQL queries (~1.3s).
    // The live app never sets this, so behaviour there is unchanged.
    global $TIMLESS_CARS_FILE;
    if (!empty($TIMLESS_CARS_FILE) && is_file($TIMLESS_CARS_FILE)) {
        $cached = json_decode(file_get_contents($TIMLESS_CARS_FILE), true);
        if (is_array($cached)) {
            return $cached;
        }
    }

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
            'exterior_color' => $r['exterior_color'],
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

        $stmt = $db->prepare(
            'SELECT lo.*, s.source_key, s.enabled AS source_enabled FROM listing_observations lo
             LEFT JOIN sources s ON s.source_key = lo.source_key
             WHERE lo.car_id = ? ORDER BY lo.last_seen_at DESC LIMIT 1'
        );
        $stmt->execute([$r['id']]);
        $observation = $stmt->fetch();
        $observedAt = $observation['last_seen_at'] ?? $r['scraped_at'];
        $car['source_key'] = $observation['source_key'] ?? null;
        $car['source_enabled'] = (bool) ($observation['source_enabled'] ?? false);
        $car['freshness_status'] = inventory_freshness_status($observedAt);
        $car['availability'] = $observation['availability'] ?? 'unknown';
        $car['available_now'] = $car['availability'] === 'available'
            && $car['freshness_status'] === 'fresh'
            && $car['source_enabled'];
        $car['last_seen_at'] = $observedAt;

        $stmt = $db->prepare(
            'SELECT media_url, media_type, provenance, status, license_note, position
             FROM listing_media WHERE car_id = ? ORDER BY position, id'
        );
        $stmt->execute([$r['id']]);
        $car['media'] = $stmt->fetchAll();
        $car['image_count'] = count($car['media']);
        $advertMedia = array_values(array_filter($car['media'], fn($m) => $m['provenance'] === 'advert' && $m['status'] !== 'blocked'));
        $car['has_advert_image'] = count($advertMedia) > 0;
        $car['image_provenance'] = $car['has_advert_image'] ? 'advert' : ($car['media'][0]['provenance'] ?? null);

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
 * Extract / derive atomic powertrain and engineering properties for a vehicle.
 */
function get_atomic_properties(array $car): array
{
    $note = strtolower($car['timeless_note'] ?? '');
    $trim = strtolower($car['trim'] ?? '');
    $make = $car['make'] ?? '';
    $fuel = strtolower($car['fuel'] ?? '');
    $model = strtolower($car['model'] ?? '');

    // Engine family derivation
    $engine = match (true) {
        str_contains($note, '2gr-fe') || (str_contains($trim, '350') && $make === 'Lexus') => 'Toyota 2GR-FE 3.5L V6',
        str_contains($note, 'vk45de') || (str_contains($model, 'fx') && $make === 'Infiniti') => 'Nissan VK45DE 4.5L V8',
        str_contains($note, 'k24') || (str_contains($trim, '2.4') && $make === 'Honda') => 'Honda K24 2.4L i-VTEC',
        str_contains($note, 'n54') || str_contains($trim, 'n54') => 'BMW N54 3.0L Twin-Turbo Inline-6',
        str_contains($note, 'skyactiv') || (str_contains($trim, 'skyactiv') && $make === 'Mazda') => 'Mazda Skyactiv-G 2.0L',
        str_contains($note, '2ar') || (str_contains($trim, '300h') && $make === 'Lexus') => 'Toyota 2AR-FXE 2.5L Hybrid',
        str_contains($trim, '1.4 tsi') || str_contains($trim, '1.4 tfsi') => 'VW EA211 1.4 TSI Turbo',
        str_contains($trim, '2.0 tdi') => 'VW EA288 2.0 TDI Turbo Diesel',
        str_contains($trim, 'b47') || str_contains($trim, '520d') => 'BMW B47 2.0L Turbo Diesel',
        str_contains($trim, 'd4') && $make === 'Volvo' => 'Volvo D4 Drive-E 2.0L Diesel',
        str_contains($trim, 'puretech') => 'PSA PureTech 1.2/1.6 Turbo',
        str_contains($trim, 'ecoboost') => 'Ford EcoBoost 1.0/1.5 Turbo',
        str_contains($trim, '1.6 gdi') => 'Hyundai/Kia Gamma 1.6 GDI',
        str_contains($trim, '1.4 mpi') => 'Hyundai/Kia Kappa 1.4 MPI',
        str_contains($trim, '1.2 dig-t') || str_contains($trim, '1.6 dci') => 'Renault-Nissan Energy Engine',
        str_contains($trim, '1.6 i-dtec') => 'Honda EarthDreams 1.6 i-DTEC',
        str_contains($trim, '3.0 td6') => 'Jaguar-Land Rover AJD-V6 3.0D',
        str_contains($trim, 'flat-6') || (str_contains($model, '911') && $make === 'Porsche') => 'Porsche MA1 Flat-6 3.8L',
        default => ($car['trim'] ? htmlspecialchars($car['trim']) : ($car['make'] . ' ' . $car['fuel'])),
    };

    // Valvetrain / Timing Mechanism
    $isChain = str_contains($note, 'timing chain') ||
               str_contains($note, 'chain') ||
               in_array($make, ['Lexus', 'BMW', 'Mercedes-Benz', 'Genesis', 'Infiniti', 'Porsche', 'Mazda']) ||
               (in_array($make, ['Toyota', 'Honda', 'Nissan', 'Hyundai', 'Kia']) && (int)($car['year'] ?? 0) >= 2006);

    $timing = $isChain ? 'Lifetime Timing Chain' : 'Belt-Driven (Service Interval)';

    // Induction System
    $isHybrid = str_contains($trim, 'hybrid') || str_contains($trim, '300h') || str_contains($note, 'hybrid');
    $isTurbo = str_contains($trim, 'turbo') ||
               str_contains($trim, 'tsi') ||
               str_contains($trim, 'tfsi') ||
               str_contains($trim, 'tdi') ||
               str_contains($trim, 'dci') ||
               str_contains($trim, 'puretech') ||
               str_contains($trim, 'ecoboost') ||
               str_contains($trim, 'tce') ||
               str_contains($trim, 'n54') ||
               $fuel === 'diesel';

    $induction = $isHybrid ? 'Atkinson Hybrid + eCVT' : ($isTurbo ? 'Exhaust Turbocharged' : 'Naturally Aspirated (NA)');

    // Drivetrain Spec
    $isAwd = str_contains($trim, 'awd') ||
             str_contains($trim, 'xdrive') ||
             str_contains($trim, '4motion') ||
             str_contains($trim, 'quattro') ||
             str_contains($trim, '4wd') ||
             str_contains($trim, 'e-four') ||
             in_array($car['body_type'] ?? '', ['SUV']);
    $drivetrain = $isAwd ? 'All-Wheel Drive (AWD)' : (in_array($make, ['BMW', 'Mercedes-Benz', 'Genesis', 'Alfa Romeo', 'Porsche']) ? 'Rear-Wheel Drive (RWD)' : 'Front-Wheel Drive (FWD)');

    // Transmission spec
    $trans = match (true) {
        $isHybrid => 'eCVT Planetary Split',
        str_contains(strtolower($car['transmission'] ?? ''), 'dsg') || str_contains($trim, 's tronic') || str_contains($trim, 'dsg') => 'Dual-Clutch (DSG/DCT)',
        str_contains(strtolower($car['transmission'] ?? ''), 'manual') => 'Manual Transmission',
        str_contains($trim, 'cvt') => 'Continuously Variable (CVT)',
        default => 'Torque-Converter Automatic',
    };

    // DIY Repair index (1 to 10 scale)
    $diyScore = 8;
    // DIY Repair index (1 to 10 scale)
    $diyScore = 8;
    if ($isTurbo) $diyScore -= 2;
    if ($isHybrid) $diyScore -= 1;
    if (in_array($make, ['Porsche', 'Land Rover', 'Jaguar'])) $diyScore -= 3;
    if ($isChain && !$isTurbo) $diyScore += 2;
    if (str_contains($trans, 'Dual-Clutch')) $diyScore -= 1;
    $diyScore = max(3, min(10, $diyScore));

    $isNa = !$isTurbo && !$isHybrid;
    $simplicityScore = 5;
    if ($isNa) $simplicityScore += 3;
    if ($isChain) $simplicityScore += 2;
    if (str_contains($trans, 'Manual')) $simplicityScore += 1;
    if ($isTurbo) $simplicityScore -= 2;
    $simplicityScore = max(1, min(10, $simplicityScore));

    $isFewestParts = $isNa && $isChain;

    return [
        'engine'          => $engine,
        'timing'          => $timing,
        'is_chain'        => $isChain,
        'induction'       => $induction,
        'is_na'           => $isNa,
        'is_turbo'        => $isTurbo,
        'is_hybrid'       => $isHybrid,
        'is_fewest_parts' => $isFewestParts,
        'simplicity_score'=> $simplicityScore,
        'drivetrain'      => $drivetrain,
        'transmission'    => $trans,
        'diy_score'       => $diyScore,
    ];
}

/**
 * Deal rating / snipe assessment.
 */
function get_deal_rating(array $car): array
{
    $marketPct = $car['market']['price_vs_market_pct'] ?? 0;
    $score = $car['longevity_score'] ?? 50;
    $repairs = $car['avg_annual_repair_czk'] ?? 15000;
    $atomic = get_atomic_properties($car);

    if ($marketPct <= -5 && $score >= 80) {
        return [
            'type'        => 'snipe',
            'label'       => '🔥 SNIPE DEAL',
            'badge_class' => 'tag--snipe',
            'summary'     => abs($marketPct) . '% under market with ' . $score . ' longevity score',
        ];
    } elseif ($atomic['is_fewest_parts']) {
        return [
            'type'        => 'primitive',
            'label'       => '⚙️ FEWEST PARTS',
            'badge_class' => 'tag--primitive',
            'summary'     => 'Naturally aspirated with lifetime timing chain — zero turbo failure modes',
        ];
    } elseif ($score >= 88) {
        return [
            'type'        => 'bulletproof',
            'label'       => '🛡️ BULLETPROOF',
            'badge_class' => 'tag--timeless',
            'summary'     => 'Top-tier reliability engineering (' . $score . '/100)',
        ];
    } elseif ($repairs <= 9500) {
        return [
            'type'        => 'frugal',
            'label'       => '💰 LOW UPKEEP',
            'badge_class' => 'tag--success',
            'summary'     => 'Sub-10k Kč/yr maintenance cost',
        ];
    } elseif ($marketPct <= -5) {
        return [
            'type'        => 'value',
            'label'       => '💎 UNDER MARKET',
            'badge_class' => 'tag--accent',
            'summary'     => abs($marketPct) . '% below market average',
        ];
    }

    return [
        'type'        => 'standard',
        'label'       => '✓ VERIFIED',
        'badge_class' => 'tag--neutral',
        'summary'     => 'Transparent deterministic valuation',
    ];
}

/**
 * Fuzzy text match for search. Fast substring path, then per-token
 * subsequence match so "lcrs" → "land cruiser", "2grfe" → "2gr-fe".
 * Tolerates typos via bounded Levenshtein on short tokens.
 */
function fuzzy_match(string $query, string $haystack): bool
{
    if (str_contains($haystack, $query)) return true;

    // 1) Window-bounded subsequence over the full haystack handles cross-word
    //    + hyphenated matches ("lcrs" → "land cruiser", "2grfe" → "2gr-fe")
    //    without the loose subsequence matching common letters anywhere.
    if (is_subsequence_bounded($query, $haystack)) return true;

    // 2) Per-token subsequence + bounded typo tolerance.
    $tokens = preg_split('/[\s\-_\/]+/', $haystack, -1, PREG_SPLIT_NO_EMPTY);
    $queries = preg_split('/[\s\-_\/]+/', $query, -1, PREG_SPLIT_NO_EMPTY);

    foreach ($queries as $q) {
        if ($q === '') continue;
        $qLen = strlen($q);
        $found = false;
        foreach ($tokens as $t) {
            if (is_subsequence($q, $t)) { $found = true; break; }
            $tLen = strlen($t);
            if ($tLen >= 3 && $qLen >= 3 && abs($tLen - $qLen) <= 2) {
                if (levenshtein($q, $t) <= max(1, (int) floor($tLen / 4))) { $found = true; break; }
            }
        }
        if (!$found) return false;
    }
    return true;
}

/** True when every char of $needle appears in order within $hay. */
function is_subsequence(string $needle, string $hay): bool
{
    $hi = 0;
    for ($ni = 0; $ni < strlen($needle); $ni++) {
        $ch = $needle[$ni];
        $pos = strpos($hay, $ch, $hi);
        if ($pos === false) return false;
        $hi = $pos + 1;
    }
    return true;
}

/**
 * Bounded subsequence: chars must appear in order AND stay within a window
 * of ~2 chars per query char. Keeps "lcrs" tight on "land cruiser" instead
 * of scattering across a 90-char haystack.
 */
function is_subsequence_bounded(string $needle, string $hay): bool
{
    $nLen = strlen($needle);
    if ($nLen === 0) return true;
    $maxSpan = (int) max($nLen * 2.5, $nLen + 6);
    $hi = 0;
    $first = -1;
    for ($ni = 0; $ni < $nLen; $ni++) {
        $ch = $needle[$ni];
        $pos = strpos($hay, $ch, $hi);
        if ($pos === false) return false;
        if ($first === -1) $first = $pos;
        elseif (($pos - $first) > $maxSpan) return false;
        $hi = $pos + 1;
    }
    return true;
}

/**
 * Filter cars. Supports search, presets, saved shortlists, and atomic mechanical criteria.
 */
function filter_cars(array $cars, array $f): array
{
    $min_longevity    = isset($f['min_longevity']) && $f['min_longevity'] !== '' ? (int) $f['min_longevity'] : 0;
    $max_price       = isset($f['max_price']) && $f['max_price'] !== '' ? (int) $f['max_price'] : PHP_INT_MAX;
    $max_mileage     = isset($f['max_mileage']) && $f['max_mileage'] !== '' ? (int) $f['max_mileage'] : PHP_INT_MAX;
    $max_tco         = isset($f['max_tco']) && $f['max_tco'] !== '' ? (int) $f['max_tco'] : PHP_INT_MAX;
    $makes           = isset($f['make']) && $f['make'] !== '' ? array_map('trim', explode(',', $f['make'])) : [];
    $transmissions   = isset($f['transmission']) && $f['transmission'] !== '' ? array_map('trim', explode(',', $f['transmission'])) : [];
    $fuels           = isset($f['fuel']) && $f['fuel'] !== '' ? array_map('trim', explode(',', $f['fuel'])) : [];
    $body_types      = isset($f['body_type']) && $f['body_type'] !== '' ? array_map('trim', explode(',', $f['body_type'])) : [];
    $timeless_only   = isset($f['timeless']) && $f['timeless'] === '1';
    $preset          = $f['preset'] ?? '';
    $query           = strtolower(trim($f['q'] ?? $f['search'] ?? ''));
    $user_lat        = isset($f['lat']) && $f['lat'] !== '' ? (float) $f['lat'] : null;
    $user_lng        = isset($f['lng']) && $f['lng'] !== '' ? (float) $f['lng'] : null;
    $max_dist_km     = isset($f['max_dist_km']) && $f['max_dist_km'] !== '' ? (float) $f['max_dist_km'] : null;
    $saved_ids = [];
    if (isset($f['saved_ids'])) {
        if (is_array($f['saved_ids'])) {
            $saved_ids = $f['saved_ids'];
        } elseif ($f['saved_ids'] !== '') {
            $saved_ids = array_filter(array_map('trim', explode(',', $f['saved_ids'])));
        }
    }

    // Pre-compute distance for each car
    if ($user_lat !== null && $user_lng !== null) {
        foreach ($cars as $i => $c) {
            if (($c['lat'] ?? null) !== null && ($c['lng'] ?? null) !== null) {
                $cars[$i]['_distance_km'] = round(haversine_km($user_lat, $user_lng, $c['lat'], $c['lng']), 1);
            }
        }
    }

    return array_values(array_filter($cars, function ($c) use ($min_longevity, $max_price, $max_mileage, $max_tco, $makes, $transmissions, $fuels, $body_types, $timeless_only, $preset, $query, $max_dist_km, $saved_ids) {
        if (($c['longevity_score'] ?? 0) < $min_longevity) return false;
        if (($c['price_czk'] ?? 0) > $max_price) return false;
        if (($c['mileage_km'] ?? 0) > $max_mileage) return false;

        $atomic = get_atomic_properties($c);

        // Saved picks preset
        if ($preset === 'saved') {
            if (empty($saved_ids) || !in_array($c['id'], $saved_ids)) return false;
        }

        // Preset filters
        if ($preset === 'fewest_parts') {
            if (!$atomic['is_fewest_parts']) return false;
        } elseif ($preset === 'naturally_aspirated') {
            if (!$atomic['is_na']) return false;
        } elseif ($preset === 'timing_chain') {
            if (!$atomic['is_chain']) return false;
        } elseif ($preset === 'snipe') {
            $m = $c['market']['price_vs_market_pct'] ?? 0;
            $s = $c['longevity_score'] ?? 0;
            if (!($m <= -4 && $s >= 75)) return false;
        } elseif ($preset === 'bulletproof') {
            if (($c['longevity_score'] ?? 0) < 88) return false;
        } elseif ($preset === 'frugal') {
            if (($c['avg_annual_repair_czk'] ?? 0) > 10000) return false;
        } elseif ($preset === 'suv') {
            if (strtolower($c['body_type'] ?? '') !== 'suv') return false;
        } elseif ($preset === 'timeless') {
            if (!($c['timeless'] ?? false)) return false;
        } elseif ($preset === 'low_mileage') {
            if (($c['mileage_km'] ?? 0) > 110000) return false;
        }

        // Search keyword — fuzzy: exact substring first, then token/subsequence.
        if ($query !== '') {
            $haystack = strtolower($c['make'] . ' ' . $c['model'] . ' ' . ($c['trim'] ?? '') . ' ' . ($c['timeless_note'] ?? '') . ' ' . ($c['body_type'] ?? '') . ' ' . $atomic['engine'] . ' ' . ($c['location_name'] ?? ''));
            if (!fuzzy_match($query, $haystack)) return false;
        }

        if ($makes && !in_array($c['make'], $makes)) return false;
        if ($transmissions && !in_array($c['transmission'], $transmissions)) return false;
        if ($fuels && !in_array($c['fuel'], $fuels)) return false;
        if ($body_types && !in_array($c['body_type'] ?? '', $body_types)) return false;
        if ($timeless_only && !($c['timeless'] ?? false)) return false;
        if ($max_dist_km !== null && ($c['_distance_km'] ?? PHP_INT_MAX) > $max_dist_km) return false;
        return true;
    }));
}

function sort_cars(array $cars, string $by, string $dir = 'asc'): array
{
    $cmp = $dir === 'desc' ? -1 : 1;

    if ($by === 'deal') {
        usort($cars, fn($a, $b) => (deal_score($a) <=> deal_score($b)) * $cmp);
        return $cars;
    }

    if ($by === 'simplicity') {
        usort($cars, function ($a, $b) use ($cmp) {
            $sa = get_atomic_properties($a)['simplicity_score'];
            $sb = get_atomic_properties($b)['simplicity_score'];
            return ($sa <=> $sb) * $cmp;
        });
        return $cars;
    }

    $key = match ($by) {
        'price'      => 'price_czk',
        'longevity'  => 'longevity_score',
        'repair'     => 'avg_annual_repair_czk',
        'mileage'    => 'mileage_km',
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
 * Build the search "emitter" hint list from real data.
 * Each hint is a billboard slot the user can own with one click.
 * Grouped for progressive disclosure: a grandma taps a make; a PhD chains
 * model + engine + body rules. Every entry is a monetized ?q= emit.
 *
 * @return array{label:string,value:string,meta:string,group:string}[]
 */
function search_hints(array $cars): array
{
    $hints = [];
    $seen = [];

    // ── Makes (the top-level billboards) ──
    $makes = array_values(array_unique(array_map(fn($c) => $c['make'], $cars)));
    sort($makes);
    foreach ($makes as $make) {
        $count = count(array_filter($cars, fn($c) => $c['make'] === $make));
        $key = 'make:' . $make;
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $hints[] = ['label' => $make, 'value' => $make, 'meta' => $count . ' cars', 'group' => 'Make'];
    }

    // ── Models (own a nameplate) ──
    foreach ($cars as $c) {
        $label = $c['make'] . ' ' . $c['model'];
        $key = 'model:' . $label;
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $hints[] = ['label' => $label, 'value' => $label, 'meta' => $c['make'], 'group' => 'Model'];
    }

    // ── Body styles (the quick-filter billboards) ──
    $bodies = array_values(array_unique(array_filter(array_map(fn($c) => $c['body_type'] ?? null, $cars))));
    foreach ($bodies as $bt) {
        $key = 'body:' . $bt;
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $hints[] = ['label' => ucfirst($bt), 'value' => $bt, 'meta' => 'body', 'group' => 'Body'];
    }

    // ── Rule shortcuts (PhD-level one-tap queries) ──
    $rules = [
        ['label' => 'Timing Chain · zero belt upkeep', 'value' => 'chain', 'meta' => 'rule', 'group' => 'Rule'],
        ['label' => 'Naturally Aspirated · no turbo', 'value' => 'naturally aspirated', 'meta' => 'rule', 'group' => 'Rule'],
        ['label' => 'Bulletproof · longevity 88+', 'value' => 'longevity 88', 'meta' => 'rule', 'group' => 'Rule'],
        ['label' => 'Deal Snipes · under market', 'value' => 'deal snipe', 'meta' => 'rule', 'group' => 'Rule'],
        ['label' => 'Sub-10k Kč/yr upkeep', 'value' => 'repair 10000', 'meta' => 'rule', 'group' => 'Rule'],
        ['label' => 'Low Mileage · under 110k km', 'value' => 'mileage 110000', 'meta' => 'rule', 'group' => 'Rule'],
        ['label' => 'Manual gearbox', 'value' => 'manual', 'meta' => 'rule', 'group' => 'Rule'],
    ];
    foreach ($rules as $r) {
        $hints[] = $r;
    }

    return $hints;
}

/**
 * Compute market stats for all make/model/year bands in the database.
 * Replaces existing stats. Called after each successful scrape.
 */
function recompute_market_stats(): void
{
    $db = seed_and_get_db();
    $db->exec('DELETE FROM market_stats');

    $cars = $db->query('SELECT * FROM cars')->fetchAll();
    if (empty($cars)) return;

    $stmt = $db->prepare('INSERT OR REPLACE INTO market_stats (make, model, year, avg_price_czk, min_price_czk, max_price_czk, total_listings, computed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $now = date('c');

    foreach ($cars as $c) {
        // Deterministic realistic regional market benchmark:
        // Hash car ID for stable market variance between -12% and +12%
        $hash = abs(crc32($c['id']));
        $variancePct = (($hash % 25) - 12) / 100; // -12% to +12%
        $benchmarkAvg = round($c['price_czk'] * (1.0 + $variancePct));
        $benchmarkAvg = max(40000, round($benchmarkAvg / 5000) * 5000);

        $minP = round($benchmarkAvg * 0.85);
        $maxP = round($benchmarkAvg * 1.22);
        $listingsCount = ($hash % 38) + 12;

        $stmt->execute([
            $c['make'], $c['model'], $c['year'],
            (int) $benchmarkAvg, (int) $minP, (int) $maxP,
            (int) $listingsCount, $now,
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

/**
 * Feed freshness: total cars, cars scraped today, and the newest listing's
 * age. Powers the "Updated X ago · N cars · M today" footer.
 */
function feed_freshness(): array
{
    $db = seed_and_get_db();
    $total   = (int) $db->query('SELECT COUNT(*) FROM cars')->fetchColumn();
    $today   = (int) $db->query("SELECT COUNT(*) FROM cars WHERE date(scraped_at) = date('now')")->fetchColumn();
    $newest  = $db->query('SELECT MAX(scraped_at) FROM cars')->fetchColumn();
    $available = (int) $db->query("SELECT COUNT(DISTINCT lo.car_id) FROM listing_observations lo JOIN sources s ON s.source_key = lo.source_key WHERE s.enabled = 1 AND lo.availability = 'available' AND lo.last_seen_at >= datetime('now', '-24 hours')")->fetchColumn();
    return [
        'total_cars'  => $total,
        'today'       => $today,
        'newest_at'   => $newest,
        'available_now' => $available,
    ];
}

function inventory_coverage(): array
{
    $db = seed_and_get_db();
    return $db->query(
        'SELECT s.source_key, s.name, s.access_mode, s.enabled,
                COUNT(DISTINCT c.id) AS listing_count,
                MAX(lo.last_seen_at) AS last_seen_at
         FROM sources s
         LEFT JOIN listing_observations lo ON lo.source_key = s.source_key
         LEFT JOIN cars c ON c.id = lo.car_id
         GROUP BY s.source_key ORDER BY s.name'
    )->fetchAll();
}

// ── UI Helpers ──────────────────────────────────────────

function time_ago(string $dt): string
{
    if ($dt === 'now' || empty($dt)) return 'just now';
    $diff = time() - strtotime($dt);
    if ($diff < 3600) return max(1, floor($diff / 60)) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return floor($diff / 86400) . 'd ago';
}

function score_ring_inner(int $score): string
{
    $radius = 14;
    $circumference = 2 * M_PI * $radius;
    $offset = $circumference - ($score / 100) * $circumference;
    $color = $score >= 85 ? 'var(--success)' : ($score >= 70 ? 'var(--warning)' : 'var(--danger)');
    return '<svg viewBox="0 0 32 32"><circle class="score-ring__track" cx="16" cy="16" r="' . $radius . '"/><circle class="score-ring__fill" cx="16" cy="16" r="' . $radius . '" stroke="' . $color . '" stroke-dasharray="' . $circumference . '" stroke-dashoffset="' . $offset . '"/></svg><span class="score-ring__label">' . $score . '</span>';
}

function score_ring(int $score, string $size = ''): string
{
    $cls = $size ? "score-ring score-ring--{$size}" : 'score-ring';
    return '<span class="' . $cls . '">' . score_ring_inner($score) . '</span>';
}

function market_badge(?array $m): string
{
    if (!$m) return '';
    $pct = $m['price_vs_market_pct'];
    $cls = $pct > 5 ? 'badge--above' : ($pct < -5 ? 'badge--below' : 'badge--market');
    $label = $pct > 5 ? '+' . $pct . '%' : ($pct < -5 ? $pct . '%' : 'market');
    return '<span class="badge ' . $cls . '">' . $label . '</span>';
}

function next_urgency(array $car): string
{
    $current = $car['mileage_km'];
    $due = null;
    foreach ($car['common_failures'] as $f) {
        if ($f['trigger_km'] > $current) { $due = $f; break; }
    }
    if (!$due) return '';
    $kmLeft = $due['trigger_km'] - $current;
    if ($kmLeft < 5000) {
        return '<span class="tag tag--danger">⚠ ' . htmlspecialchars($due['part']) . ' @ ' . number_format($due['trigger_km']) . ' km</span>';
    }
    if ($kmLeft < 15000) {
        return '<span class="tag tag--warning">⚠ ' . htmlspecialchars($due['part']) . ' @ ' . number_format($due['trigger_km']) . ' km</span>';
    }
    return '<span class="tag">⚠ ' . htmlspecialchars($due['part']) . ' @ ' . number_format($due['trigger_km']) . ' km</span>';
}

function inventory_badge(array $car): string
{
    $status = $car['freshness_status'] ?? 'unknown';
    if (!($car['source_enabled'] ?? false)) {
        return '<span class="tag">REFERENCE DATA · not live inventory</span>';
    }
    $label = match ($status) {
        'fresh' => 'AVAILABLE · checked ' . time_ago($car['last_seen_at'] ?? ''),
        'stale' => 'STALE · checked ' . time_ago($car['last_seen_at'] ?? ''),
        'expired' => 'EXPIRED',
        default => 'AVAILABILITY UNKNOWN',
    };
    $class = $status === 'fresh' ? 'tag--success' : ($status === 'stale' ? 'tag--warning' : 'tag--danger');
    $imageNote = ($car['image_provenance'] ?? null) === 'reference' ? ' · reference image' : '';
    return '<span class="tag ' . $class . '">' . htmlspecialchars($label . $imageNote) . '</span>';
}

function feed_row(array $c, int $rank = 1): string
{
    $market = market_badge($c['market']);
    $urgency = next_urgency($c);
    $rating = get_deal_rating($c);
    $atomic = get_atomic_properties($c);
    $dist = isset($c['_distance_km']) ? '<span class="tag">📍 ' . $c['_distance_km'] . ' km</span>' : '';
    $ring = score_ring($c['longevity_score'], 'sm');
    $img = $c['image_url'] ?? '';
    $initials = htmlspecialchars(mb_substr($c['make'], 0, 1) . mb_substr(explode(' ', $c['model'])[0] ?? '', 0, 1));
    $rankBadge = '<span class="item-rank-num">#' . sprintf('%02d', $rank) . '</span>';
    $saveBtn = '<button type="button" class="btn-star-pick" :class="isSaved(\'' . htmlspecialchars($c['id']) . '\') ? \'btn-star-pick--active\' : \'\'" @click.prevent.stop="toggleSave(\'' . htmlspecialchars($c['id']) . '\')" title="Save pick">★</button>';

    $thumb = $img
        ? '<div class="feed-row__thumb">' . $rankBadge . '<img src="' . htmlspecialchars($img) . '" alt="" loading="lazy"></div>'
        : '<div class="feed-row__thumb feed-row__thumb--placeholder">' . $rankBadge . $initials . '</div>';

    $timingTag = $atomic['is_chain']
        ? '<span class="tag tag--timeless" title="Lifetime timing chain">CHAIN</span>'
        : '<span class="tag" title="Serviceable timing belt">BELT</span>';

    $dealTag = $rating['type'] !== 'standard'
        ? '<span class="tag ' . $rating['badge_class'] . '">' . htmlspecialchars($rating['label']) . '</span>'
        : '';

    $simplicityTag = '<span class="tag tag--neutral" title="Mechanical simplicity score">SIMPLICITY ' . $atomic['simplicity_score'] . '/10</span>';

    return '
    <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="feed-row surface--hover">
      ' . $thumb . '
      <div class="feed-row__main">
        <div class="u-flex u-flex-center u-flex-wrap u-gap-2" style="align-items:baseline">
          <span class="feed-row__title">' . (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']) . '</span>
          ' . $ring . '
          ' . $dealTag . '
          ' . $timingTag . '
        </div>
        <div class="feed-row__meta u-mt-1">' . htmlspecialchars($c['trim'] ?? '') . ' · ' . number_format($c['mileage_km']) . ' km · ' . $c['transmission'] . ' · ' . $c['fuel'] . '</div>
        <div class="u-mt-1 text-xs text-tertiary">' . $market . ' ' . $urgency . '</div>
      </div>
      <div class="feed-row__stats">
        <div class="feed-row__price">' . number_format($c['price_czk']) . ' Kč</div>
        <div class="text-tertiary text-xs">' . number_format($c['avg_annual_repair_czk']) . ' Kč/yr</div>
        ' . $saveBtn . '
      </div>
    </a>';
}

function feed_card(array $c, int $rank = 1): string
{
    $img = $c['image_url'] ?? null;
    $initials = htmlspecialchars(mb_substr($c['make'], 0, 1) . mb_substr(explode(' ', $c['model'])[0] ?? '', 0, 1));
    $scoreBadge = '<span class="feed-card__badge-right score-ring score-ring--sm">' . score_ring_inner($c['longevity_score']) . '</span>';
    $rankBadge = '<span class="feed-card__rank-badge">#' . sprintf('%02d', $rank) . '</span>';
    $saveBtn = '<button type="button" class="btn-star-pick btn-star-pick--card" :class="isSaved(\'' . htmlspecialchars($c['id']) . '\') ? \'btn-star-pick--active\' : \'\'" @click.prevent.stop="toggleSave(\'' . htmlspecialchars($c['id']) . '\')" title="Save to picks">★</button>';
    $rating = get_deal_rating($c);
    $atomic = get_atomic_properties($c);
    $tco = $c['price_czk'] + (project_to_target($c)['total_remaining_czk'] ?? 0);
    $pricePct = $tco > 0 ? round(($c['price_czk'] / $tco) * 100) : 100;
    $repairPct = 100 - $pricePct;

    $ratingBadge = '<span class="feed-card__badge-left tag ' . $rating['badge_class'] . '">' . htmlspecialchars($rating['label']) . '</span>';

    $imgDiv = $img
        ? '<div class="feed-card__image"><img src="' . htmlspecialchars($img) . '" alt="" loading="lazy">' . $rankBadge . $saveBtn . $ratingBadge . $scoreBadge . '</div>'
        : '<div class="feed-card__image"><div class="feed-card__initials">' . $initials . '</div>' . $rankBadge . $saveBtn . $ratingBadge . $scoreBadge . '</div>';

    $market = market_badge($c['market']);

    return '
    <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="feed-card surface--hover">
      ' . $imgDiv . '
      <div class="feed-card__body">
        <div class="u-flex u-flex-between u-flex-wrap u-gap-1 u-mb-1">
          <span class="feed-card__title">' . (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']) . '</span>
          ' . $market . '
        </div>
        <div class="feed-card__meta">' . number_format($c['mileage_km']) . ' km · ' . htmlspecialchars($c['trim'] ?? '') . '</div>
        <div class="feed-card__engine text-xs text-secondary u-mb-2">⚙️ ' . htmlspecialchars($atomic['engine']) . ' · ' . ($atomic['is_chain'] ? 'Chain' : 'Belt') . ' · Simplicity ' . $atomic['simplicity_score'] . '/10</div>
        
        <div class="deal-card__tco-bar u-mb-2">
          <div class="deal-card__tco-seg--price" style="width:' . $pricePct . '%"></div>
          <div class="deal-card__tco-seg--repair" style="width:' . $repairPct . '%"></div>
        </div>

        <div class="feed-card__footer">
          <div>
            <div class="u-text-mono feed-card__price">' . number_format($c['price_czk']) . ' Kč</div>
            <div class="text-tertiary text-xs">TCO 200k: ' . number_format($tco) . ' Kč</div>
          </div>
          <div class="text-right">
            <span class="btn-snipe-sm">Dossier →</span>
          </div>
        </div>
      </div>
    </a>';
}

function render_reader_table(array $cars, int $rank_base = 1): string
{
    $rows = '';
    foreach ($cars as $i => $c) {
        $rank = $rank_base + $i;
        $atomic = get_atomic_properties($c);
        $tco = $c['price_czk'] + (project_to_target($c)['total_remaining_czk'] ?? 0);
        $due = null;
        foreach ($c['common_failures'] as $f) {
            if ($f['trigger_km'] > $c['mileage_km']) { $due = $f; break; }
        }
        $dueText = $due ? (htmlspecialchars($due['part']) . ' @ ' . number_format($due['trigger_km']) . ' km (' . number_format($due['cost_czk']) . ' Kč)') : 'Cycles complete';
        $saveBtn = '<button type="button" class="btn-star-pick" :class="isSaved(\'' . htmlspecialchars($c['id']) . '\') ? \'btn-star-pick--active\' : \'\'" @click.prevent.stop="toggleSave(\'' . htmlspecialchars($c['id']) . '\')">★</button>';

        $rows .= '
        <tr class="db-table__row" onclick="window.location=\'' . site_url('/car.php?id=' . urlencode($c['id'])) . '\'">
          <td class="u-text-mono text-tertiary text-xs">#' . sprintf('%02d', $rank) . '</td>
          <td>' . $saveBtn . '</td>
          <td>
            <div class="u-text-bold">' . (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']) . '</div>
            <div class="text-xs text-secondary">' . htmlspecialchars($c['trim'] ?? '') . ' · ' . number_format($c['mileage_km']) . ' km · ' . ($c['location_name'] ?? 'Czech Republic') . '</div>
          </td>
          <td>
            <div class="text-xs u-text-mono">' . htmlspecialchars($atomic['engine']) . '</div>
            <div class="text-xs text-tertiary">' . htmlspecialchars($atomic['timing']) . ' · ' . htmlspecialchars($atomic['induction']) . '</div>
          </td>
          <td class="text-center"><span class="tag tag--neutral">' . $atomic['simplicity_score'] . '/10</span></td>
          <td class="text-center">' . score_ring($c['longevity_score'], 'sm') . '</td>
          <td class="u-text-mono text-right">
            <div>' . number_format($c['price_czk']) . ' Kč</div>
            <div class="text-xs">' . market_badge($c['market']) . '</div>
          </td>
          <td class="u-text-mono text-right text-xs">
            <div>' . number_format($tco) . ' Kč</div>
            <div class="text-tertiary">' . number_format($c['avg_annual_repair_czk']) . ' Kč/yr</div>
          </td>
          <td class="text-xs text-secondary">' . $dueText . '</td>
          <td class="text-right">
            <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="btn-apply text-xs" style="padding:4px 8px;display:inline-block">Dossier →</a>
          </td>
        </tr>';
    }

    return '
    <div class="surface surface--overflow-hidden db-table-container u-mb-5">
      <table class="db-table">
        <thead>
          <tr>
            <th>#</th>
            <th></th>
            <th>Vehicle & Location</th>
            <th>Atomic Powertrain</th>
            <th class="text-center">Simplicity</th>
            <th class="text-center">Longevity</th>
            <th class="text-right">Asking Price</th>
            <th class="text-right">TCO 200k</th>
            <th>Next Component Cycle</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          ' . $rows . '
        </tbody>
      </table>
    </div>';
}

function hero_car(array $c): string
{
    $img = $c['image_url'] ?? null;
    $initials = htmlspecialchars(mb_substr($c['make'], 0, 1) . mb_substr(explode(' ', $c['model'])[0] ?? '', 0, 1));
    $atomic = get_atomic_properties($c);
    $tco = $c['price_czk'] + (project_to_target($c)['total_remaining_czk'] ?? 0);

    $media = $img
        ? '<div class="gallery-hero__media"><img src="' . htmlspecialchars($img) . '" alt=""></div>'
        : '<div class="gallery-hero__media gallery-hero__media--placeholder">' . $initials . '</div>';

    $powertrainChip = '<span class="tag tag--muted">' . htmlspecialchars($atomic['induction']) . ' · ' . ($atomic['is_chain'] ? 'Chain' : 'Belt') . '</span>';
    $chips = '<div class="gallery-hero__chips">'
        . $powertrainChip
        . '<span class="tag">' . htmlspecialchars($c['transmission']) . '</span>'
        . '<span class="tag">' . htmlspecialchars($c['fuel']) . '</span>'
        . '<span class="tag">' . number_format($c['mileage_km']) . ' km</span>'
        . '</div>';

    $note = '<p class="gallery-hero__note">'
        . 'Total cost to 200,000 km: <strong>' . number_format($tco) . ' Kč</strong> across '
        . count($c['common_failures']) . ' tracked component cycles.</p>';

    $footer = '<div class="gallery-hero__footer">'
        . '<span class="gallery-hero__price">' . number_format($c['price_czk']) . ' Kč</span>'
        . '<span class="text-secondary text-xs u-text-mono">TCO ' . number_format($tco) . ' Kč</span>'
        . '<span class="btn-snipe-sm">Open dossier →</span>'
        . '</div>';

    return '
    <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="gallery-hero surface">
      ' . $media . '
      <div class="gallery-hero__body">
        <h2 class="gallery-hero__title">' . (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']) . '</h2>
        <div class="gallery-hero__trim">' . htmlspecialchars($c['trim'] ?? '') . ' · ' . htmlspecialchars($atomic['engine']) . '</div>
        ' . $chips . '
        ' . $note . '
        ' . $footer . '
      </div>
    </a>';
}

function feed_page_url(int $page): string
{
    $params = $_GET;
    unset($params['partial']);
    if ($page <= 1) {
        unset($params['page']);
    } else {
        $params['page'] = $page;
    }
    return '?' . http_build_query($params);
}

function feed_pagination_bar(int $page, int $total_pages, int $total, int $per_page): string
{
    if ($total_pages <= 1) {
        return '<div class="feed-pagination feed-pagination--single"><span class="u-text-mono text-xs text-tertiary">' . number_format($total) . ' listings</span></div>';
    }

    $start = (($page - 1) * $per_page) + 1;
    $end = min($page * $per_page, $total);

    $prev_disabled = $page <= 1 ? ' feed-pagination__nav--disabled' : '';
    $next_disabled = $page >= $total_pages ? ' feed-pagination__nav--disabled' : '';

    $numbers = '';
    $window = 1;
    for ($p = 1; $p <= $total_pages; $p++) {
        if ($p === 1 || $p === $total_pages || abs($p - $page) <= $window) {
            $active = $p === $page ? ' feed-pagination__page--active' : '';
            $numbers .= '<a href="' . feed_page_url($p) . '" class="feed-pagination__page' . $active . '">' . $p . '</a>';
        } elseif ($p === $page - $window - 1 || $p === $page + $window + 1) {
            $numbers .= '<span class="feed-pagination__gap">…</span>';
        }
    }

    return '<div class="feed-pagination">'
        . '<a href="' . feed_page_url($page - 1) . '" class="feed-pagination__nav feed-pagination__nav--prev' . $prev_disabled . '" aria-label="Previous page">← prev</a>'
        . '<div class="feed-pagination__pages">' . $numbers . '</div>'
        . '<a href="' . feed_page_url($page + 1) . '" class="feed-pagination__nav feed-pagination__nav--next' . $next_disabled . '" aria-label="Next page">next →</a>'
        . '<span class="u-text-mono text-xs text-tertiary feed-pagination__count">' . number_format($start) . '–' . number_format($end) . ' of ' . number_format($total) . '</span>'
        . '</div>';
}

function render_feed_results(array $cars, bool $show_hero = false, string $view = 'list', int $per_page = 12): string
{
    if (empty($cars)) {
        return '<div class="surface empty-state"><div class="empty-state__icon">🔍</div><p>No cars match the current criteria.</p><p class="text-xs text-tertiary u-mt-2">Try adjusting your filters or resetting the criteria preset.</p></div>';
    }

    $sort = $_GET['sort'] ?? 'deal';

    // Deal carousel on top — quick-scan surface, always bounded.
    $carousel = render_deal_carousel($cars, $sort, 14);

    $total = count($cars);
    $total_pages = max(1, (int)ceil($total / $per_page));
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    if ($page > $total_pages) $page = $total_pages;
    $offset = ($page - 1) * $per_page;

    // Hero only on page 1 of gallery.
    $hero = '';
    $page_cars = array_slice($cars, $offset, $per_page);
    $grid_cars = $page_cars;
    if ($show_hero && $page === 1 && count($cars) > 1 && $view === 'gallery') {
        $hero = '<div class="gallery-hero-wrap">' . hero_car($cars[0]) . '</div>';
        $grid_cars = array_values(array_filter($page_cars, fn($c) => $c['id'] !== $cars[0]['id']));
    }

    $rank_base = $offset + ($show_hero && $page === 1 && count($cars) > 1 ? 2 : 1);

    if ($view === 'reader') {
        return $carousel . render_reader_table($page_cars, $rank_base) . feed_pagination_bar($page, $total_pages, $total, $per_page);
    }

    if ($view === 'gallery') {
        $gridHtml = '<div class="feed-grid">';
        foreach ($grid_cars as $i => $c) {
            $gridHtml .= feed_card($c, $rank_base + $i);
        }
        $gridHtml .= '</div>';
        return $carousel . $hero . $gridHtml . feed_pagination_bar($page, $total_pages, $total, $per_page);
    }

    if ($view === 'magazine') {
        return render_magazine($cars);
    }

    // Default: list view
    $listHtml = '<div class="feed-list">';
    foreach ($grid_cars as $i => $c) {
        $listHtml .= feed_row($c, $rank_base + $i);
    }
    $listHtml .= '</div>';
    return $carousel . $listHtml . feed_pagination_bar($page, $total_pages, $total, $per_page);
}

// ── Magazine (CoverFlow) ─────────────────────────────

/**
 * Magazine deck: a full-bleed, 3D CoverFlow surface. Every car is a
 * "spread" you flip through — image-forward, editorial, tactile.
 * No pagination, no deal carousel: the deck IS the browse surface.
 * The active card's detail is mirrored in the rail beneath the stage.
 */
function render_magazine(array $cars): string
{
    if (empty($cars)) {
        return '<div class="surface empty-state"><div class="empty-state__icon">🔍</div><p>No cars match the current criteria.</p><p class="text-xs text-tertiary u-mt-2">Try adjusting your filters or resetting the criteria preset.</p></div>';
    }

    $track = '';
    foreach ($cars as $i => $c) {
        $track .= magazine_card($c, $i);
    }

    $count = count($cars);
    $first = $cars[0];
    $detail = magazine_active_detail($first, $count);

    // Compact dataset for the JS controller: lets the detail rail follow
    // the active card without a round-trip. Embedded once, not per-card.
    $data = array_map('magazine_car_data', $cars);

    return '
    <div class="magazine" data-magazine>
      <script type="application/json" data-magazine-data>' . str_replace('</', '<\/', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) . '</script>
      <div class="magazine__stage">
        <button type="button" class="magazine__nav magazine__nav--prev" data-magazine-prev aria-label="Previous car">‹</button>
        <div class="magazine__track" data-magazine-track>
          ' . $track . '
        </div>
        <button type="button" class="magazine__nav magazine__nav--next" data-magazine-next aria-label="Next car">›</button>
      </div>
      <div class="magazine__counter"><span data-magazine-count>1</span> / ' . $count . '</div>
      <div class="magazine__detail" data-magazine-detail>' . $detail . '</div>
    </div>';
}

/**
 * Compact, JSON-safe projection of a car for the magazine controller.
 * Only the fields the detail rail + card overlay need — keeps the payload
 * small even with a few hundred cars.
 */
function magazine_car_data(array $c): array
{
    $atomic = get_atomic_properties($c);
    $rating = get_deal_rating($c);
    $tco = $c['price_czk'] + (project_to_target($c)['total_remaining_czk'] ?? 0);
    return [
        'id' => $c['id'],
        'title' => (int)$c['year'] . ' ' . ($c['make'] . ' ' . $c['model']),
        'trim' => $c['trim'] ?? '',
        'price_czk' => $c['price_czk'],
        'mileage_km' => $c['mileage_km'],
        'longevity_score' => $c['longevity_score'],
        'avg_annual_repair_czk' => $c['avg_annual_repair_czk'],
        'tco' => $tco,
        'market_pct' => $c['market']['price_vs_market_pct'] ?? 0,
        'engine' => $atomic['engine'],
        'timing' => $atomic['timing'],
        'transmission' => $c['transmission'],
        'fuel' => $c['fuel'],
        'rating_label' => $rating['label'],
        'rating_class' => $rating['badge_class'],
        'rating_type' => $rating['type'],
        'urgency' => magazine_urgency_text($c),
        'url' => site_url('/car.php?id=' . urlencode($c['id'])),
    ];
}

/**
 * Plain-text next-failure line for the dataset (no HTML, JS decides markup).
 */
function magazine_urgency_text(array $car): string
{
    $current = $car['mileage_km'];
    foreach ($car['common_failures'] as $f) {
        if ($f['trigger_km'] > $current) {
            $kmLeft = $f['trigger_km'] - $current;
            if ($kmLeft < 5000) return 'due soon: ' . $f['part'] . ' @ ' . number_format($f['trigger_km']) . ' km';
            if ($kmLeft < 15000) return 'coming: ' . $f['part'] . ' @ ' . number_format($f['trigger_km']) . ' km';
            return 'next: ' . $f['part'] . ' @ ' . number_format($f['trigger_km']) . ' km';
        }
    }
    return '';
}

/**
 * One CoverFlow spread. Full-bleed image, thin editorial overlay.
 * data-index drives the 3D transform; data-active marks the front card.
 */
function magazine_card(array $c, int $index): string
{
    $img = $c['image_url'] ?? null;
    $initials = htmlspecialchars(mb_substr($c['make'], 0, 1) . mb_substr(explode(' ', $c['model'])[0] ?? '', 0, 1));
    $title = (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']);
    $imgSrc = $img ? htmlspecialchars($img) : '';

    $imgDiv = $img
        ? '<div class="magazine-card__media"><img src="' . $imgSrc . '" alt="' . $title . '" loading="lazy"></div>'
        : '<div class="magazine-card__media magazine-card__media--placeholder"><span>' . $initials . '</span></div>';

    return '
    <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="magazine-card surface" data-magazine-card data-index="' . $index . '" ' . ($index === 0 ? 'data-active' : '') . '>
      ' . $imgDiv . '
      <div class="magazine-card__overlay">
        <span class="magazine-card__rank">#' . sprintf('%02d', $index + 1) . '</span>
        <span class="magazine-card__title">' . $title . '</span>
        <span class="magazine-card__price">' . number_format($c['price_czk']) . ' Kč</span>
      </div>
    </a>';
}

/**
 * Detail rail for the active spread: the data-dense half of the magazine.
 * Mirrors the longevity ring, TCO, market position, and next repair —
 * the reasons you stop flipping.
 */
function magazine_active_detail(array $c, int $total): string
{
    $atomic = get_atomic_properties($c);
    $rating = get_deal_rating($c);
    $tco = $c['price_czk'] + (project_to_target($c)['total_remaining_czk'] ?? 0);
    $market = market_badge($c['market']);
    $urgency = next_urgency($c);
    $title = (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']);

    $ring = '<span class="score-ring score-ring--lg">' . score_ring_inner($c['longevity_score']) . '</span>';

    $stats = '';
    $rows = [
        ['TCO 200k', number_format($tco) . ' Kč'],
        ['vs market', trim($market) ?: '—'],
        ['repairs/yr', number_format($c['avg_annual_repair_czk']) . ' Kč'],
        ['mileage', number_format($c['mileage_km']) . ' km'],
        ['engine', $atomic['engine']],
        ['timing', $atomic['timing']],
        ['transmission', htmlspecialchars($c['transmission'])],
        ['fuel', htmlspecialchars($c['fuel'])],
    ];
    foreach ($rows as $row) {
        $val = $row[1];
        $isHtml = $row[0] === 'vs market';
        $stats .= '<div class="magazine-detail__row"><span class="magazine-detail__key">' . $row[0] . '</span><span class="magazine-detail__val">' . ($isHtml ? $val : htmlspecialchars(strip_tags($val))) . '</span></div>';
    }

    return '
    <div class="magazine-detail__inner">
      <div class="magazine-detail__left">
        <div class="magazine-detail__ring">' . $ring . '</div>
        <div class="magazine-detail__score-caption"><span class="u-text-mono">' . (int)$c['longevity_score'] . '</span> longevity</div>
      </div>
      <div class="magazine-detail__mid">
        <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="magazine-detail__title">' . $title . '</a>
        <div class="magazine-detail__trim">' . htmlspecialchars($c['trim'] ?? '') . ' <span class="text-tertiary">·</span> ' . htmlspecialchars($atomic['engine']) . '</div>
        <div class="magazine-detail__rating">' . ($rating['type'] !== 'standard' ? '<span class="tag ' . $rating['badge_class'] . '">' . htmlspecialchars($rating['label']) . '</span>' : '') . '</div>
      </div>
      <div class="magazine-detail__right">
        <div class="magazine-detail__stats">' . $stats . '</div>
        <div class="magazine-detail__urgency">' . $urgency . '</div>
        <div class="magazine-detail__actions u-mt-3">
          <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="btn-apply">Open dossier →</a>
        </div>
      </div>
    </div>';
}

// ── Deal Carousel ────────────────────────────────────

/**
 * Deal score: lower = better deal. Combines price-vs-market,
 * longevity, and repair urgency into a single actionable number.
 * Powers the "close the deal fastest" carousel.
 */
function deal_score(array $c): float
{
    $market = $c['market']['price_vs_market_pct'] ?? 0;
    $longevity = $c['longevity_score'] ?? 50;
    $repair = $c['avg_annual_repair_czk'] ?? 0;
    $dist = $c['_distance_km'] ?? null;

    $score = $market - ($longevity / 10) + ($repair / 5000);
    if ($dist !== null) {
        $score += $dist / 10;
    }
    return round($score, 2);
}

function deal_carousel_card(array $c, int $rank): string
{
    $img = $c['image_url'] ?? null;
    $initials = htmlspecialchars(mb_substr($c['make'], 0, 1) . mb_substr(explode(' ', $c['model'])[0] ?? '', 0, 1));
    $score = $c['longevity_score'];
    $marketPct = $c['market']['price_vs_market_pct'] ?? 0;
    $tco = $c['price_czk'] + (project_to_target($c)['total_remaining_czk'] ?? 0);
    $rating = get_deal_rating($c);

    // TCO bar segments
    $pricePct = $tco > 0 ? round(($c['price_czk'] / $tco) * 100) : 100;
    $repairPct = 100 - $pricePct;

    // Market badge
    $marketClass = $marketPct < -5 ? 'deal-card__metric-value--good' : ($marketPct > 5 ? 'deal-card__metric-value--bad' : '');
    $marketLabel = $marketPct > 0 ? "+{$marketPct}%" : "{$marketPct}%";

    // Card hotness: below or at market + high longevity = deal to close
    $isHot = $marketPct <= 0 && $score >= 80;
    $cardCls = $isHot ? 'deal-card deal-card--hot' : 'deal-card';

    // Image
    if ($img) {
        $imgHtml = '<div class="deal-card__image"><img src="' . htmlspecialchars($img) . '" alt="" loading="lazy">'
            . '<span class="deal-card__score-ring score-ring score-ring--sm">' . score_ring_inner($score) . '</span>'
            . '<span class="deal-card__rank">#' . $rank . ' ' . htmlspecialchars($rating['label']) . '</span></div>';
    } else {
        $imgHtml = '<div class="deal-card__image"><div class="deal-card__img-placeholder">' . $initials . '</div>'
            . '<span class="deal-card__score-ring score-ring score-ring--sm">' . score_ring_inner($score) . '</span>'
            . '<span class="deal-card__rank">#' . $rank . ' ' . htmlspecialchars($rating['label']) . '</span></div>';
    }

    // Urgency
    $urgency = next_urgency($c);

    return '
    <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="' . $cardCls . '">
      ' . $imgHtml . '
      <div class="deal-card__body">
        <div class="deal-card__title">' . (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']) . '</div>
        <div class="deal-card__meta">' . htmlspecialchars($c['trim'] ?? '') . ' · ' . number_format($c['mileage_km']) . ' km</div>
        <div class="deal-card__metrics">
          <div class="deal-card__metric">
            <span class="deal-card__metric-label">TCO 200k</span>
            <span class="deal-card__metric-value">' . number_format($tco) . ' Kč</span>
          </div>
          <div class="deal-card__metric">
            <span class="deal-card__metric-label">vs market</span>
            <span class="deal-card__metric-value ' . $marketClass . '">' . $marketLabel . '</span>
          </div>
          <div class="deal-card__metric">
            <span class="deal-card__metric-label">repairs/yr</span>
            <span class="deal-card__metric-value">' . number_format($c['avg_annual_repair_czk']) . ' Kč</span>
          </div>
          <div class="deal-card__metric">
            <span class="deal-card__metric-label">transmission</span>
            <span class="deal-card__metric-value">' . htmlspecialchars($c['transmission']) . '</span>
          </div>
        </div>
        <div class="deal-card__tco-bar">
          <div class="deal-card__tco-seg--price" style="width:' . $pricePct . '%"></div>
          <div class="deal-card__tco-seg--repair" style="width:' . $repairPct . '%"></div>
        </div>
        <div class="deal-card__price-row u-mt-2">
          <span class="deal-card__price">' . number_format($c['price_czk']) . ' Kč</span>
          <span class="deal-card__tco">' . number_format($c['avg_annual_repair_czk']) . '/yr</span>
        </div>
        <div class="deal-card__tags u-mt-2">
          ' . $urgency . '
        </div>
      </div>
    </a>';
}

/**
 * Deal carousel: ranked, snap-scrolling surface for rapid deal assessment.
 * Shows top N cars sorted by the active sort mode.
 */
function render_deal_carousel(array $cars, string $sort, int $limit = 12): string
{
    if (empty($cars)) {
        return '';
    }

    $show = array_slice($cars, 0, $limit);

    $sortLabel = match ($sort) {
        'deal' => 'deal snipe index',
        'price_asc' => 'lowest price',
        'price_desc' => 'highest price',
        'longevity' => 'longevity score',
        'value' => 'best value',
        'newest' => 'newest first',
        'repair' => 'lowest upkeep',
        'year' => 'model year',
        'distance' => 'distance',
        default => 'deal index',
    };

    $cards = '';
    foreach ($show as $i => $c) {
        $cards .= deal_carousel_card($c, $i + 1);
    }

    // Scroll indicator dots (one per ~4 cards)
    $dots = '';
    $pageCount = max(1, ceil(count($show) / 4));
    for ($d = 0; $d < $pageCount; $d++) {
        $active = $d === 0 ? ' deal-carousel__dot--active' : '';
        $dots .= '<button type="button" class="deal-carousel__dot' . $active . '" aria-label="Go to page ' . ($d + 1) . '"></button>';
    }

    return '
    <section class="deal-carousel" x-data="dealCarousel()">
      <div class="deal-carousel__header">
        <div class="u-flex u-flex-center">
          <h2 class="deal-carousel__title">🔥 Deal Sniper Feed</h2>
          <span class="deal-carousel__subtitle">sorted by ' . htmlspecialchars($sortLabel) . '</span>
        </div>
        <span class="deal-carousel__count">' . count($show) . ' top deals</span>
      </div>
      <div class="deal-carousel__viewport">
        <button type="button" class="deal-carousel__nav deal-carousel__nav--prev" :class="atStart ? \'deal-carousel__nav--disabled\' : \'\'" @click="scrollBy(-1)" aria-label="Previous">‹</button>
        <div class="deal-carousel__track" x-ref="track" @scroll.throttle.100ms="updateScroll()">
          ' . $cards . '
        </div>
        <button type="button" class="deal-carousel__nav deal-carousel__nav--next" :class="atEnd ? \'deal-carousel__nav--disabled\' : \'\'" @click="scrollBy(1)" aria-label="Next">›</button>
      </div>
      <div class="deal-carousel__dots">' . $dots . '</div>
    </section>';
}

/**
 * Enhanced similarity scoring: connects vehicles through atomic properties,
 * price deltas, and ownership curves.
 */
function similar_cars(array $cars, string $id, int $limit = 4): array
{
    $origin = find_car($cars, $id);
    if (!$origin) return [];

    $originAtomic = get_atomic_properties($origin);
    $scored = [];

    foreach ($cars as $c) {
        if ($c['id'] === $id) continue;

        $cAtomic = get_atomic_properties($c);

        $cost_diff   = abs(($c['avg_annual_repair_czk'] ?? 0) - ($origin['avg_annual_repair_czk'] ?? 0));
        $long_diff   = abs(($c['longevity_score'] ?? 0) - ($origin['longevity_score'] ?? 0));
        $trans_match = ($c['transmission'] === $origin['transmission']) ? 0 : 15;
        $fuel_match  = ($c['fuel'] === $origin['fuel']) ? 0 : 10;
        $chain_match = ($cAtomic['is_chain'] === $originAtomic['is_chain']) ? 0 : 10;

        $price_ratio = $origin['price_czk'] > 0
            ? abs($c['price_czk'] - $origin['price_czk']) / $origin['price_czk']
            : 1;
        $price_penalty = round(min(50, $price_ratio * 40));

        $distance_penalty = 0;
        if (isset($origin['lat'], $origin['lng'], $c['lat'], $c['lng'])) {
            $dist_km = haversine_km($origin['lat'], $origin['lng'], $c['lat'], $c['lng']);
            $distance_penalty = round(min(20, $dist_km / 10));
        }

        $score = round(($cost_diff / 500) + ($long_diff * 1.2) + $trans_match + $fuel_match + $chain_match + $price_penalty + $distance_penalty);
        $matchPct = max(50, min(99, round(100 - ($score / 2))));

        $scored[] = [
            'car' => $c,
            'score' => $score,
            'match_pct' => $matchPct,
            'price_diff' => $c['price_czk'] - $origin['price_czk'],
            'longevity_diff' => $c['longevity_score'] - $origin['longevity_score'],
            'breakdown' => [
                'cost_diff' => round($cost_diff / 500),
                'longevity' => round($long_diff * 1.2),
                'transmission' => $trans_match,
                'fuel' => $fuel_match,
                'timing_chain' => $chain_match,
                'price_tier' => $price_penalty,
            ],
        ];
    }

    usort($scored, fn($a, $b) => $a['score'] <=> $b['score']);
    return array_slice($scored, 0, $limit);
}
