<?php
/**
 * views/checkout_sandbox.php — Test / Sandbox Checkout Simulator.
 */
ob_start();
$car = $reqCar;
?>

<div class="container--narrow u-mt-5 u-mb-8">
  <div class="u-mb-4">
    <a href="<?= site_url('/car.php?id=' . urlencode($car['id'])) ?>" class="text-sm text-tertiary">← cancel and return to listing</a>
  </div>

  <div class="surface surface--overflow-hidden" style="border:1px solid var(--border-strong)">
    <div style="background:var(--surface-2);padding:var(--space-4) var(--space-5);border-bottom:1px solid var(--border)">
      <div class="u-flex u-flex-between" style="align-items:center">
        <span class="tag tag--timeless">HOSTED CHECKOUT (TEST SANDBOX)</span>
        <span class="u-text-mono text-xs text-tertiary">#<?= htmlspecialchars($req['id']) ?></span>
      </div>
    </div>

    <div style="padding:var(--space-6)">
      <h1 style="font-size:var(--font-size-2xl);margin-bottom:var(--space-2)">Order Summary</h1>
      <p class="text-secondary text-sm u-mb-4">
        Buyer Decision Report for <strong><?= (int)$car['year'] ?> <?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></strong>
      </p>

      <div class="surface surface--callout u-mb-4">
        <div class="u-flex u-flex-between u-mb-2">
          <span>Buyer Decision Report</span>
          <span class="u-text-mono"><strong><?= number_format($req['amount_czk']) ?> <?= htmlspecialchars($req['currency']) ?></strong></span>
        </div>
        <div class="u-flex u-flex-between text-xs text-tertiary">
          <span>VAT (21% included)</span>
          <span class="u-text-mono"><?= number_format(round($req['amount_czk'] * 0.21 / 1.21)) ?> <?= htmlspecialchars($req['currency']) ?></span>
        </div>
        <div class="u-flex u-flex-between text-xs text-tertiary u-mt-1">
          <span>Delivery Email</span>
          <span><?= htmlspecialchars($req['email']) ?></span>
        </div>
      </div>

      <div class="surface" style="padding:var(--space-4);background:var(--surface-2);margin-bottom:var(--space-5)">
        <h4 style="margin-bottom:var(--space-1);font-size:var(--font-size-sm)">🧪 Sandbox Mode Active</h4>
        <p class="text-xs text-secondary">
          This checkout simulator lets you verify the complete payment confirmation, webhook idempotency, and immutable report generation without live credit card credentials.
        </p>
      </div>

      <form method="POST" action="/checkout/sandbox/confirm">
        <input type="hidden" name="req" value="<?= htmlspecialchars($req['id']) ?>">
        <input type="hidden" name="session_id" value="<?= htmlspecialchars($sessionId) ?>">

        <button type="submit" class="btn-apply" style="width:100%;padding:var(--space-3) var(--space-4);font-size:var(--font-size-base);cursor:pointer">
          ✓ Confirm Test Payment (<?= number_format($req['amount_czk']) ?> Kč) & Unlock Report →
        </button>
      </form>

      <div class="u-text-center u-mt-3">
        <a href="<?= site_url('/car.php?id=' . urlencode($car['id'])) ?>" class="text-xs text-tertiary">
          Cancel payment and return
        </a>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Checkout — Buyer Decision Report';
require __DIR__ . '/layout.php';
