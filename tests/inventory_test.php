<?php
require __DIR__ . '/../src/Inventory.php';

function expect_same(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . " (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")");
    }
}

$now = new DateTimeImmutable('2026-08-23T12:00:00+00:00');
expect_same('fresh', inventory_freshness_status('2026-08-23T11:00:00+00:00', $now), 'recent observations are fresh');
expect_same('stale', inventory_freshness_status('2026-08-22T11:59:00+00:00', $now), '24-hour-old observations are stale');
expect_same('expired', inventory_freshness_status('2026-08-20T11:59:00+00:00', $now), '72-hour-old observations are expired');
expect_same(false, inventory_is_available('2026-08-22T11:00:00+00:00', $now), 'stale listings are not available now');
expect_same(true, inventory_is_available('2026-08-23T11:00:00+00:00', $now), 'fresh listings are available now');

echo "inventory tests passed\n";
