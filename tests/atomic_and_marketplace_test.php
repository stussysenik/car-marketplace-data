<?php
/**
 * Test atomic properties, deal rating engine, presets, search, and images.
 */
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/CarService.php';

echo "Running Atomic Powertrain & Marketplace Intelligence tests...\n";

$cars = load_cars();
assert(count($cars) >= 200, "Expected >= 200 cars in database, got " . count($cars));

// 1. Check all cars have local images
$missing = 0;
foreach ($cars as $c) {
    assert(!empty($c['image_url']), "Car {$c['id']} missing image_url");
    $imgPath = __DIR__ . '/../' . ltrim($c['image_url'], '/');
    if (!file_exists($imgPath)) {
        $missing++;
    }
}
assert($missing === 0, "All " . count($cars) . " cars must have local image files on disk. Missing: $missing");
echo "  ✓ " . count($cars) . "/" . count($cars) . " vehicles have valid local image assets on disk (100% coverage)\n";

// 2. Check Atomic Powertrain derivation & Simplicity scores
$chainCount = 0;
$beltCount = 0;
$naCount = 0;
$fewestPartsCount = 0;
foreach ($cars as $c) {
    $atomic = get_atomic_properties($c);
    assert(!empty($atomic['engine']), "Car {$c['id']} missing engine family");
    assert(!empty($atomic['timing']), "Car {$c['id']} missing timing valvetrain");
    assert(!empty($atomic['induction']), "Car {$c['id']} missing induction");
    assert(!empty($atomic['transmission']), "Car {$c['id']} missing transmission spec");
    assert(!empty($atomic['drivetrain']), "Car {$c['id']} missing drivetrain");
    assert($atomic['diy_score'] >= 1 && $atomic['diy_score'] <= 10, "Invalid DIY score for {$c['id']}");
    assert($atomic['simplicity_score'] >= 1 && $atomic['simplicity_score'] <= 10, "Invalid Simplicity score for {$c['id']}");
    if ($atomic['is_chain']) $chainCount++; else $beltCount++;
    if ($atomic['is_na']) $naCount++;
    if ($atomic['is_fewest_parts']) $fewestPartsCount++;
}
assert($chainCount > 0 && $beltCount > 0, "Expected mix of timing chain and belt vehicles");
assert($fewestPartsCount > 0, "Expected vehicles with fewest moving parts");
echo "  ✓ Atomic powertrain properties derived for all " . count($cars) . " vehicles (Chain: $chainCount, Belt: $beltCount, NA: $naCount, Fewest Parts: $fewestPartsCount)\n";

// 3. Check Deal Rating Engine
$snipeCount = 0;
foreach ($cars as $c) {
    $rating = get_deal_rating($c);
    assert(!empty($rating['label']), "Car {$c['id']} missing deal rating label");
    assert(!empty($rating['badge_class']), "Car {$c['id']} missing badge class");
    if ($rating['type'] === 'snipe') $snipeCount++;
}
assert($snipeCount > 0, "Expected at least one snipe deal");
echo "  ✓ Deal rating and snipes computed successfully ($snipeCount deals flagged)\n";

// 4. Test Criteria Presets
$fewestPartsPreset = filter_cars($cars, ['preset' => 'fewest_parts']);
assert(count($fewestPartsPreset) > 0, "Fewest parts preset returned 0 cars");
foreach ($fewestPartsPreset as $c) {
    $at = get_atomic_properties($c);
    assert($at['is_fewest_parts'], "Expected fewest moving parts on {$c['id']}");
}

$naPreset = filter_cars($cars, ['preset' => 'naturally_aspirated']);
assert(count($naPreset) > 0, "NA preset returned 0 cars");

$chainPreset = filter_cars($cars, ['preset' => 'timing_chain']);
assert(count($chainPreset) > 0, "Chain preset returned 0 cars");

$snipePreset = filter_cars($cars, ['preset' => 'snipe']);
assert(count($snipePreset) > 0, "Snipe preset returned 0 cars");

$bulletproofPreset = filter_cars($cars, ['preset' => 'bulletproof']);
assert(count($bulletproofPreset) > 0, "Bulletproof preset returned 0 cars");
foreach ($bulletproofPreset as $c) {
    assert($c['longevity_score'] >= 88, "Bulletproof car had longevity < 88: {$c['id']}");
}

$frugalPreset = filter_cars($cars, ['preset' => 'frugal']);
assert(count($frugalPreset) > 0, "Frugal preset returned 0 cars");
foreach ($frugalPreset as $c) {
    assert($c['avg_annual_repair_czk'] <= 10000, "Frugal car had repairs > 10000: {$c['id']}");
}

$savedPreset = filter_cars($cars, ['preset' => 'saved', 'saved_ids' => [$cars[0]['id'], $cars[1]['id']]]);
assert(count($savedPreset) === 2, "Saved picks preset failed");

echo "  ✓ Criteria presets (Fewest Parts, NA, Chain, Snipe, Bulletproof, Frugal, Saved Picks) verified\n";

// 5. Test Keyword Search
$toyotaSearch = filter_cars($cars, ['q' => 'toyota']);
assert(count($toyotaSearch) > 0, "Search 'toyota' failed");

$v6Search = filter_cars($cars, ['q' => 'v6']);
assert(count($v6Search) > 0, "Search 'v6' failed");
echo "  ✓ Search query filter verified\n";

// 6. Test Similar Cars
$similar = similar_cars($cars, $cars[0]['id'], 4);
assert(count($similar) === 4, "Expected 4 similar cars");
foreach ($similar as $s) {
    assert($s['match_pct'] >= 50 && $s['match_pct'] <= 100, "Invalid match percentage");
    assert(isset($s['price_diff']), "Missing price_diff");
    assert(isset($s['longevity_diff']), "Missing longevity_diff");
}
echo "  ✓ Similar cars connectivity verified\n";

echo "All Atomic & Marketplace Intelligence tests passed! ✓\n";
