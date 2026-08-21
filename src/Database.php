<?php
/**
 * SQLite database helper. Thin wrapper around the singleton PDO connection.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $path = __DIR__ . '/../data/timeless.db';
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA journal_mode=WAL');
        $pdo->exec('PRAGMA foreign_keys=ON');

        // Check if schema is already applied
        $tableExists = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='cars'")->fetch();
        if (!$tableExists) {
            $schema = file_get_contents(__DIR__ . '/../data/schema.sql');
            $pdo->exec($schema);
        }
    }
    return $pdo;
}

/**
 * Seed the database from the JSON file if the cars table is empty.
 */
function seed_from_json(): void
{
    try {
        $db = db();
        $count = $db->query('SELECT COUNT(*) FROM cars')->fetchColumn();
        if ($count > 0) return;

        $jsonPath = __DIR__ . '/../data/cars.json';
        if (!file_exists($jsonPath)) return;

        $json = json_decode(file_get_contents($jsonPath), true);
        if (!$json || !isset($json['cars'])) return;

        $cars = $json['cars'];
        $now = date('c');

        $carStmt = $db->prepare('INSERT INTO cars (id, make, model, trim, year, mileage_km, price_czk, fuel, transmission, body_type, image_url, longevity_score, avg_annual_repair_czk, timeless, timeless_note, scraped_at, source_url, source_name, lat, lng) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

        $repairStmt = $db->prepare('INSERT INTO repair_items (car_id, part, category, trigger_km, cost_czk, labor_hours, difficulty) VALUES (?, ?, ?, ?, ?, ?, ?)');

        $categoryMap = [
            'Water pump' => 'engine', 'Timing belt + water pump' => 'engine',
            'Timing chain' => 'engine', 'Oil filter housing gasket leak' => 'engine',
            'High-pressure fuel pump (HPFP)' => 'engine', 'Injectors (N54)' => 'engine',
            'Turbocharger' => 'engine', 'Turbocharger (rebuild)' => 'engine',
            'Turbocharger (carbon/actuator)' => 'engine', 'Turbo wastegate rattle / replacement' => 'engine',
            'EGR valve' => 'exhaust', 'EGR valve + cooler clean/replace' => 'exhaust',
            'DPF (diesel particulate filter)' => 'exhaust', 'DPF' => 'exhaust',
            'Catalytic converter' => 'exhaust', 'Catalytic converter (wear)' => 'exhaust',
            'Oxygen sensor' => 'exhaust',
            'Brake pads + rotors (full set)' => 'brakes', 'Brake pads + rotors (full)' => 'brakes',
            'Brakes (pads+rotors all)' => 'brakes',
            'Front suspension bushings' => 'suspension', 'Struts (front pair)' => 'suspension',
            'Air suspension strut (if equipped)' => 'suspension',
            'Air suspension strut (Airmatic, rear)' => 'suspension',
            'Fuel pump' => 'drivetrain', 'Camshaft position sensor' => 'electrical',
            'Transmission service (full)' => 'drivetrain', 'Clutch kit' => 'drivetrain',
            'Clutch kit (heavy duty)' => 'drivetrain', 'Dual-mass flywheel + clutch' => 'drivetrain',
            'DSG mechatronic unit' => 'drivetrain', 'DSG service (if auto) / Clutch (if manual)' => 'drivetrain',
            'Injection pump service' => 'engine',
            'Front axle seals + wheel bearings' => 'suspension',
            'Leaf spring bushings' => 'suspension',
            'Motor mounts (set of 3)' => 'engine',
            'Window regulators (rear)' => 'body',
            'Coil pack + spark plugs' => 'electrical',
            '7G-Tronic conductor plate' => 'drivetrain',
            'CV axle boots' => 'drivetrain',
        ];

        foreach ($cars as $c) {
            $carStmt->execute([
                $c['id'], $c['make'], $c['model'], $c['trim'] ?? null,
                $c['year'], $c['mileage_km'], $c['price_czk'],
                $c['fuel'], $c['transmission'], $c['body_type'] ?? null,
                $c['image_url'] ?? null, $c['longevity_score'],
                $c['avg_annual_repair_czk'], $c['timeless'] ? 1 : 0,
                $c['timeless_note'] ?? null, $now, $c['source_url'] ?? null, $c['source_name'] ?? null,
                $c['lat'] ?? null, $c['lng'] ?? null,
            ]);

            foreach ($c['common_failures'] ?? [] as $f) {
                $cat = $categoryMap[$f['part']] ?? 'other';
                $difficulty = 'shop';
                $labor = match ($cat) {
                    'brakes' => 2.0, 'engine' => 4.0, 'drivetrain' => 6.0,
                    'suspension' => 3.5, 'electrical' => 2.5, 'exhaust' => 3.0,
                    default => 2.0,
                };
                $repairStmt->execute([
                    $c['id'], $f['part'], $cat, $f['trigger_km'], $f['cost_czk'],
                    $labor, $difficulty,
                ]);
            }
        }

        // Compute initial market stats
        recompute_market_stats();
    } catch (Throwable $e) {
        // Silently fail — seed data is not critical for app operation
        error_log('Seed failed: ' . $e->getMessage());
    }
}
