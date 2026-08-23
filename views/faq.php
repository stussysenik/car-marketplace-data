<?php
/**
 * views/faq.php — Frequently Asked Questions.
 */
ob_start();
?>

<div class="container--narrow u-mt-5 u-mb-8">
  <div class="u-mb-4">
    <a href="/" class="text-sm text-tertiary">← home</a>
  </div>

  <h1 style="font-size:var(--font-size-3xl);margin-bottom:var(--space-2)">A clearer answer before you buy.</h1>
  <p class="text-secondary text-sm u-mb-5">Browse the marketplace free. Pay once for the evidence pack on the exact car you are considering.</p>

  <div class="surface paywall-plan-card paywall-plan-card--featured u-mb-5" style="padding:var(--space-5);border:2px solid var(--accent)">
    <div class="tag tag--timeless u-mb-2">ONE CAR · ONE DECISION</div>
    <div class="u-flex u-flex-between u-flex-wrap u-gap-3" style="align-items:baseline">
      <h2 style="margin:0">Buyer Decision Report</h2>
      <div class="u-text-mono" style="font-size:28px;font-weight:700;color:var(--accent)">299 Kč</div>
    </div>
    <p class="text-sm text-secondary u-mt-2 u-mb-3">A one-time, immutable report you can use at the viewing, during negotiation, and after you get home.</p>
    <ul class="text-sm text-secondary u-flex u-flex-col u-gap-2" style="padding-left:var(--space-3);line-height:1.5">
      <li>✓ Projected repair and maintenance schedule to 200,000 km</li>
      <li>✓ Market-price and total-cost context for this listing</li>
      <li>✓ Parts, cost, urgency, and inspection leverage points</li>
      <li>✓ Shareable link and print / save-to-PDF layout</li>
    </ul>
    <p class="text-xs text-tertiary u-mt-3">No subscription. No vehicle transaction. Not a physical inspection or guarantee.</p>
  </div>

  <div class="chapter">
    <h2>What is the Buyer Decision Report?</h2>
    <p class="u-mt-2 text-secondary">
      It is a comprehensive pre-purchase intelligence document for a specific car. It provides an immutable snapshot of upcoming failure points, expected maintenance schedule to 200,000 km, parts catalog pricing, and empirical price-negotiation points.
    </p>
  </div>

  <div class="chapter">
    <h2>How is Total Cost of Ownership (TCO) calculated?</h2>
    <p class="u-mt-2 text-secondary">
      TCO combines the asking purchase price plus all anticipated repair and maintenance costs from the car's current mileage to 200,000 km.
    </p>
  </div>

  <div class="chapter">
    <h2>How do I receive the report after purchase?</h2>
    <p class="u-mt-2 text-secondary">
      The report unlocks on your screen after payment confirmation and generates a shareable access link. You can also print or save it as a clean PDF at any time.
    </p>
  </div>

  <div class="chapter">
    <h2>Is this a physical inspection?</h2>
    <p class="u-mt-2 text-secondary">
      No. Timeless provides deterministic fleet maintenance analytics and wear curves. We always recommend performing a physical mechanical inspection in addition to using our data.
    </p>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = 'FAQ — Timeless';
require __DIR__ . '/layout.php';
