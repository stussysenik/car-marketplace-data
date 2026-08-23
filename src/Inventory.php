<?php

/** Classify an observation for user-facing availability decisions. */
function inventory_freshness_status(?string $observedAt, ?DateTimeImmutable $now = null): string
{
    if (!$observedAt) return 'unknown';

    try {
        $observed = new DateTimeImmutable($observedAt);
    } catch (Exception) {
        return 'unknown';
    }

    $now ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $age = max(0, $now->getTimestamp() - $observed->getTimestamp());
    if ($age <= 24 * 3600) return 'fresh';
    if ($age <= 72 * 3600) return 'stale';
    return 'expired';
}

function inventory_is_available(?string $observedAt, ?DateTimeImmutable $now = null): bool
{
    return inventory_freshness_status($observedAt, $now) === 'fresh';
}
