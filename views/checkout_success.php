<?php
/**
 * views/checkout_success.php — Payment confirmation & report receipt.
 */
ob_start();
?>

<div class="container--narrow u-mt-5 u-mb-8">
  <div class="surface surface--overflow-hidden" style="border:1px solid var(--border-strong);padding:var(--space-6)">
    <div class="u-text-center u-mb-4">
      <div style="font-size:3rem;margin-bottom:var(--space-2)">✓</div>
      <h1 style="font-size:var(--font-size-2xl);margin-bottom:var(--space-2)">Payment Confirmed</h1>
      <p class="text-secondary text-sm">
        Your immutable Buyer Decision Report has been generated and unlocked.
      </p>
    </div>

    <div class="surface surface--callout u-mb-5">
      <div class="u-flex u-flex-between u-mb-2">
        <span class="text-sm">Report ID:</span>
        <span class="u-text-mono text-sm"><strong><?= htmlspecialchars($report['id']) ?></strong></span>
      </div>
      <div class="u-flex u-flex-between u-mb-2">
        <span class="text-sm">Receipt Amount:</span>
        <span class="u-text-mono text-sm"><?= number_format($report['snapshot']['request']['amount_czk']) ?> Kč</span>
      </div>
      <div class="u-flex u-flex-between">
        <span class="text-sm">Delivered to:</span>
        <span class="text-sm"><?= htmlspecialchars($report['snapshot']['request']['email']) ?></span>
      </div>
    </div>

    <div class="u-flex u-gap-3 u-flex-column">
      <a href="<?= site_url('/report?token=' . urlencode($report['access_token'])) ?>" class="btn-apply u-text-center" style="padding:var(--space-3) var(--space-4);font-size:var(--font-size-base)">
        Open Buyer Decision Report →
      </a>
      <a href="/" class="btn-secondary u-text-center">
        Return to Car Feed
      </a>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Payment Successful — Timeless';
require __DIR__ . '/layout.php';
