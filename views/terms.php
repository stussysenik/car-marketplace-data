<?php
/**
 * views/terms.php — Terms of Service and Refund Policy.
 */
ob_start();
?>

<div class="container--narrow u-mt-5 u-mb-8">
  <div class="u-mb-4">
    <a href="/" class="text-sm text-tertiary">← home</a>
  </div>

  <h1 style="font-size:var(--font-size-3xl);margin-bottom:var(--space-2)">Terms of Service & Refund Policy</h1>
  <p class="text-secondary text-sm u-mb-5">Effective: August 23, 2026</p>

  <div class="chapter">
    <h2>1. The Service</h2>
    <p class="u-mt-2 text-secondary">
      Timeless provides buyer decision intelligence, deterministic maintenance cost projections, and market comparisons for used passenger vehicles. The Buyer Decision Report is an automated digital intelligence document delivered electronically.
    </p>
  </div>

  <div class="chapter">
    <h2>2. Informational Purpose Only</h2>
    <p class="u-mt-2 text-secondary">
      Reports and metrics provided by Timeless are synthesized from fleet failure databases and automotive parts catalogs. They do not constitute mechanical inspection certificates, warranties, or legal/financial advice. Users are advised to perform physical pre-purchase vehicle inspections.
    </p>
  </div>

  <div class="chapter">
    <h2>3. Pricing & VAT</h2>
    <p class="u-mt-2 text-secondary">
      The Buyer Decision Report is priced at 299 CZK (including statutory Czech VAT). Payments are securely processed via certified hosted checkout providers (Stripe).
    </p>
  </div>

  <div class="chapter">
    <h2>4. Refund Policy</h2>
    <p class="u-mt-2 text-secondary">
      If a generated Buyer Decision Report contains corrupted data, missing projection schedules, or fails to render, contact our support team within 14 days of purchase at <code>support@timelesscars.cz</code> for an immediate full refund or reissued report token.
    </p>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Terms of Service — Timeless';
require __DIR__ . '/layout.php';
