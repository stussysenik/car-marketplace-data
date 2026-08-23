<?php
/**
 * views/privacy.php — Privacy Policy (GDPR-compliant).
 */
ob_start();
?>

<div class="container--narrow u-mt-5 u-mb-8">
  <div class="u-mb-4">
    <a href="/" class="text-sm text-tertiary">← home</a>
  </div>

  <h1 style="font-size:var(--font-size-3xl);margin-bottom:var(--space-2)">Privacy Policy</h1>
  <p class="text-secondary text-sm u-mb-5">Last updated: August 23, 2026</p>

  <div class="chapter">
    <h2>1. Privacy Principles</h2>
    <p class="u-mt-2 text-secondary">
      Timeless is designed with minimal data footprint principles. We do not sell user data, we do not run third-party advertising trackers, and we do not store customer credit card numbers on our servers.
    </p>
  </div>

  <div class="chapter">
    <h2>2. Data We Collect</h2>
    <ul style="padding-left:var(--space-4);margin-top:var(--space-2);line-height:1.7;color:var(--text-secondary)">
      <li><strong>Buyer Email Address:</strong> Collected solely to issue report access tokens and payment receipts.</li>
      <li><strong>Payment Records:</strong> Transaction IDs and payment timestamps processed securely via Stripe.</li>
      <li><strong>Anonymous Technical Logs:</strong> Standard server access logs for performance monitoring and DDoS prevention.</li>
    </ul>
  </div>

  <div class="chapter">
    <h2>3. Data Retention & Erasure</h2>
    <p class="u-mt-2 text-secondary">
      You may request complete erasure of your email and associated report request records at any time by emailing <code>privacy@timelesscars.cz</code>.
    </p>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Privacy Policy — Timeless';
require __DIR__ . '/layout.php';
