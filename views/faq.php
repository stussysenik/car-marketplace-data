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

  <h1 style="font-size:var(--font-size-3xl);margin-bottom:var(--space-2)">Pricing, Paywalls & Frequently Asked Questions</h1>
  <p class="text-secondary text-sm u-mb-5">Transparent pricing plans and everything you need to know about Timeless.</p>

  <!-- Pricing Plans Matrix -->
  <div class="paywall-pricing-grid u-mb-5">
    <div class="surface paywall-plan-card" style="padding:var(--space-5);border:1px solid var(--border)">
      <div class="tag tag--timeless u-mb-2">SINGLE VEHICLE</div>
      <h3 style="margin:0">Buyer Decision Dossier</h3>
      <div class="u-text-mono u-mt-2 u-mb-3" style="font-size:28px;font-weight:700;color:var(--accent)">299 Kč</div>
      <p class="text-xs text-secondary u-mb-3">One-time payment per vehicle. Lifetime permanent access token.</p>
      <ul class="text-xs text-secondary u-flex u-flex-col u-gap-2" style="padding-left:var(--space-3);line-height:1.5">
        <li>✓ Full 200,000 km maintenance & failure schedule</li>
        <li>✓ Exact Autodoc / OEM catalog part numbers & pricing</li>
        <li>✓ Seller negotiation leverage checklist (~10k-40k Kč discount)</li>
        <li>✓ Print-ready PDF report</li>
      </ul>
    </div>

    <div class="surface paywall-plan-card paywall-plan-card--featured" style="padding:var(--space-5);border:2px solid var(--accent)">
      <div class="tag tag--snipe u-mb-2">MOST POPULAR</div>
      <h3 style="margin:0">Deal Sniper VIP Pass</h3>
      <div class="u-text-mono u-mt-2 u-mb-3" style="font-size:28px;font-weight:700;color:var(--accent)">799 Kč <span class="text-xs text-tertiary">/ mo</span></div>
      <p class="text-xs text-secondary u-mb-3">For active car buyers hunting the best deal in the Czech Republic.</p>
      <ul class="text-xs text-secondary u-flex u-flex-col u-gap-2" style="padding-left:var(--space-3);line-height:1.5">
        <li>✓ Unlimited access to all 208 open-data vehicle dossiers</li>
        <li>✓ Instant alerts when under-market snipes are listed</li>
        <li>✓ Mechanical simplicity & fewest-moving-parts filter presets</li>
        <li>✓ Priority WhatsApp deal negotiation support</li>
      </ul>
    </div>

    <div class="surface paywall-plan-card" style="padding:var(--space-5);border:1px solid var(--border)">
      <div class="tag tag--neutral u-mb-2">DEALERS & FLEETS</div>
      <h3 style="margin:0">B2B Intelligence API</h3>
      <div class="u-text-mono u-mt-2 u-mb-3" style="font-size:28px;font-weight:700;color:var(--text)">2,490 Kč <span class="text-xs text-tertiary">/ mo</span></div>
      <p class="text-xs text-secondary u-mb-3">For dealerships, fleet managers, and automotive brokers.</p>
      <ul class="text-xs text-secondary u-flex u-flex-col u-gap-2" style="padding-left:var(--space-3);line-height:1.5">
        <li>✓ Full programmatic REST API access (`/api/cars`, `/api/analytics`)</li>
        <li>✓ Automated daily inventory valuation sync</li>
        <li>✓ Bulk CSV / JSON export of failure matrices</li>
        <li>✓ Custom SLA & dedicated support</li>
      </ul>
    </div>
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
      The report unlocks immediately on your screen upon payment confirmation and generates a permanent, shareable access token link. You can also print or save it as a clean PDF at any time.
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
