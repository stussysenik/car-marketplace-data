<?php
/**
 * views/methodology.php — Methodology and deterministic modeling explanation.
 */
ob_start();
?>

<div class="container--narrow u-mt-5 u-mb-8">
  <div class="u-mb-4">
    <a href="/" class="text-sm text-tertiary">← home</a>
  </div>

  <h1 style="font-size:var(--font-size-3xl);margin-bottom:var(--space-2)">Calculation Methodology</h1>
  <p class="lead text-secondary u-mb-5">
    How Timeless calculates longevity scores, failure projections, and Total Cost of Ownership (TCO).
  </p>

  <div class="chapter">
    <h2>1. Deterministic Ownership Cost Projections</h2>
    <p class="u-mt-2 text-secondary">
      Unlike probability-based models or black-box machine learning, Timeless uses <strong>deterministic projection functions</strong>. Given a vehicle's current mileage $M$, annual driving pace $A$, and a target mileage (typically 200,000 km), we evaluate each known failure point with trigger mileage $T$:
    </p>
    <div class="surface surface--callout u-my-3">
      <code>TCO = Asking Price + ∑ (Cost of all cataloged repair items where Current Mileage < Trigger Mileage ≤ 200,000 km)</code>
    </div>
    <p class="text-secondary">
      Every calculation is pure and reproducible: identical inputs yield identical outputs.
    </p>
  </div>

  <div class="chapter">
    <h2>2. Longevity Scoring (0 – 100)</h2>
    <p class="u-mt-2 text-secondary">
      The longevity score reflects long-term structural durability and resistance to catastrophic mechanical failures. Scores are calibrated on:
    </p>
    <ul style="padding-left:var(--space-4);margin-top:var(--space-2);line-height:1.7;color:var(--text-secondary)">
      <li><strong>Engine Architecture:</strong> Naturally aspirated port-injected Japanese powertrains score 90+, while complex direct-injected multi-turbo engines receive appropriate risk discounts.</li>
      <li><strong>Transmission Reliability:</strong> Traditional torque-converter automatics and manual gearboxes rank higher than early-generation dual-clutch or dry-clutch transmissions.</li>
      <li><strong>Electrical & Chassis Complexity:</strong> Air suspensions and complex electronic control units decrease score proportionally to real-world replacement costs.</li>
    </ul>
  </div>

  <div class="chapter">
    <h2>3. Parts & Labor Cost Calibration</h2>
    <p class="u-mt-2 text-secondary">
      Part costs are cross-referenced across Central European parts catalogs (including Autodoc, Alza Auto, and PartsSouq). Labor hours reflect standard industry repair time guides at standard Central European independent mechanic rates (~1,000 Kč/hour).
    </p>
  </div>

  <div class="chapter">
    <h2>4. Clear Data Boundaries & Disclaimers</h2>
    <p class="u-mt-2 text-secondary">
      Timeless produces researched estimates based on model-wide empirical curves. It is <strong>not</strong> an on-site physical inspection and does not account for previous owner negligence or unreported collision damage. Always verify service records before purchasing.
    </p>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Methodology — Timeless';
require __DIR__ . '/layout.php';
