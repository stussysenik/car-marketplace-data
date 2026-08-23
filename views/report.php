<?php
/**
 * views/report.php — Immutable Buyer Decision Report.
 *
 * Rendered from a frozen JSON snapshot. Clean Scandinavian styling with
 * @media print support for PDF generation and paper receipts.
 */
ob_start();

$snap = $report['snapshot'];
$car = $snap['car'];
$proj = $snap['projection'];
$req = $snap['request'];
$market = $snap['market'];
$repairs = $snap['repair_items'];
$tco = $car['price_czk'] + $proj['total_remaining_czk'];
$pricePct = $tco > 0 ? round(($car['price_czk'] / $tco) * 100) : 0;
$repairPct = 100 - $pricePct;
$reportUrl = site_url('/report?token=' . urlencode($report['access_token']));
?>

<div class="report-wrapper">
  <!-- Top Action Bar (hidden in print) -->
  <div class="report-actions u-mb-4 no-print u-flex u-flex-between u-flex-wrap" style="gap:var(--space-3);align-items:center;">
    <div>
      <a href="/" class="text-sm text-tertiary">← browse inventory</a>
      <span class="text-tertiary" style="margin:0 var(--space-2)">·</span>
      <a href="<?= site_url('/car.php?id=' . urlencode($car['id'])) ?>" class="text-sm text-secondary">view listing preview</a>
    </div>
    <div class="u-flex u-gap-2">
      <button type="button" class="btn-secondary" onclick="navigator.clipboard.writeText('<?= $reportUrl ?>').then(() => alert('Report link copied to clipboard!'))">
        🔗 copy link
      </button>
      <button type="button" class="btn-apply" onclick="window.print()">
        🖨️ print / save PDF
      </button>
    </div>
  </div>

  <!-- Report Header Card -->
  <div class="surface surface--overflow-hidden u-mb-5" style="border:1px solid var(--border-strong)">
    <div class="report-banner" style="background:var(--surface-2);padding:var(--space-4) var(--space-5);border-bottom:1px solid var(--border)">
      <div class="u-flex u-flex-between u-flex-wrap" style="gap:var(--space-2);align-items:center">
        <div>
          <span class="tag tag--timeless" style="letter-spacing:0.05em">OFFICIAL DECISION REPORT</span>
          <span class="u-text-mono text-xs text-tertiary" style="margin-left:var(--space-2)">#<?= htmlspecialchars($report['id']) ?></span>
        </div>
        <div class="text-xs text-tertiary u-text-mono">
          Generated: <?= date('Y-m-d H:i:s T', strtotime($report['generated_at'])) ?>
        </div>
      </div>
    </div>

    <div class="detail-header__inner" style="padding:var(--space-6)">
      <div class="u-flex u-flex-between u-flex-wrap" style="gap:var(--space-5)">
        <div class="u-flex u-gap-4">
          <?= score_ring($car['longevity_score'], 'lg') ?>
          <div>
            <div class="u-flex u-gap-2" style="align-items:center;margin-bottom:var(--space-1)">
              <span class="text-sm"><?= (int)$car['year'] ?></span>
              <span class="tag"><?= strtoupper(htmlspecialchars($req['data_state'])) ?></span>
              <?php if ($car['timeless']): ?>
                <span class="tag tag--timeless">TIMELESS</span>
              <?php endif; ?>
            </div>
            <h1 style="font-size:var(--font-size-3xl);margin-bottom:var(--space-1)"><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h1>
            <p class="text-secondary"><?= htmlspecialchars($car['trim'] ?? 'Standard Trim') ?></p>
            <p class="text-sm u-mt-2">
              <strong class="u-text-mono"><?= number_format($car['mileage_km']) ?> km</strong> ·
              <?= htmlspecialchars($car['transmission']) ?> ·
              <?= htmlspecialchars($car['fuel']) ?>
              <?php if (!empty($car['body_type'])): ?> · <?= htmlspecialchars($car['body_type']) ?><?php endif; ?>
            </p>
            <p class="text-xs text-tertiary u-mt-1">
              Source: <?= htmlspecialchars($car['source_name']) ?> · Prepared for: <?= htmlspecialchars($req['email']) ?>
            </p>
          </div>
        </div>

        <div class="u-text-right">
          <div class="detail-stat__label">Asking price</div>
          <div style="font-family:var(--font-mono);font-size:var(--font-size-3xl);font-weight:600"><?= number_format($car['price_czk']) ?> Kč</div>
          <?php if ($market): ?>
            <div class="u-mt-2">
              <span class="badge <?= $market['price_vs_market_pct'] > 5 ? 'badge--above' : ($market['price_vs_market_pct'] < -5 ? 'badge--below' : 'badge--market') ?>">
                <?= $market['price_vs_market_pct'] > 0 ? '+' : '' ?><?= $market['price_vs_market_pct'] ?>%
              </span>
              <span class="text-xs text-tertiary">market avg <?= number_format($market['avg_price_czk']) ?> Kč</span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- TCO Summary Stats -->
    <div class="detail-stats" style="border-top:1px solid var(--border)">
      <div class="detail-stat detail-stat--highlight">
        <div class="detail-stat__label">Total Cost to 200,000 km (TCO)</div>
        <div class="detail-stat__value" style="font-size:var(--font-size-3xl)"><?= number_format($tco) ?> Kč</div>
        <div class="tco-breakdown u-mt-2">
          <div class="tco-breakdown__bar">
            <div class="tco-breakdown__segment tco-breakdown__segment--price" style="width:<?= $pricePct ?>%"></div>
            <div class="tco-breakdown__segment tco-breakdown__segment--repair" style="width:<?= $repairPct ?>%"></div>
          </div>
          <div class="u-flex u-flex-between text-xs u-mt-1">
            <span class="text-secondary">asking <?= number_format($car['price_czk']) ?> Kč (<?= $pricePct ?>%)</span>
            <span class="text-tertiary">repairs to 200k <?= number_format($proj['total_remaining_czk']) ?> Kč (<?= $repairPct ?>%)</span>
          </div>
        </div>
      </div>
      <div class="detail-stat">
        <div class="detail-stat__label">Est. annual repairs</div>
        <div class="detail-stat__value"><?= number_format($car['avg_annual_repair_czk']) ?> Kč/yr</div>
      </div>
      <div class="detail-stat">
        <div class="detail-stat__label">Remaining to 200k</div>
        <div class="detail-stat__value"><?= number_format($proj['km_remaining']) ?> km</div>
      </div>
      <div class="detail-stat">
        <div class="detail-stat__label">Years at 15k km/yr</div>
        <div class="detail-stat__value"><?= $proj['years_to_target'] ?> yrs</div>
      </div>
    </div>
  </div>

  <!-- Buyer Negotiation & Action Points -->
  <div class="surface surface--callout u-mb-5" style="border-left:4px solid var(--accent)">
    <h3 style="margin-bottom:var(--space-2)">Negotiation & Inspection Leverage Points</h3>
    <ul style="padding-left:var(--space-4);line-height:1.7;color:var(--text-secondary);font-size:var(--font-size-sm)">
      <?php
      $nearRepairs = array_filter($repairs, fn($r) => ($r['trigger_km'] - $car['mileage_km']) <= 15000);
      ?>
      <?php if (!empty($nearRepairs)): ?>
        <li>
          <strong style="color:var(--danger)">Immediate Maintenance Item(s):</strong>
          <?php foreach ($nearRepairs as $nr): ?>
            <?= htmlspecialchars($nr['part']) ?> is typically due around <?= number_format($nr['trigger_km']) ?> km (~<?= number_format($nr['cost_czk']) ?> Kč). Ask seller for receipts showing prior replacement.
          <?php endforeach; ?>
        </li>
      <?php else: ?>
        <li>
          <strong style="color:var(--success)">Upcoming Maintenance:</strong> No critical high-cost wear items expected in the next 15,000 km.
        </li>
      <?php endif; ?>
      <?php if ($market && $market['price_vs_market_pct'] > 5): ?>
        <li>
          <strong>Price Context:</strong> Asking price is <span style="color:var(--warning)"><?= $market['price_vs_market_pct'] ?>% above</span> regional market average (<?= number_format($market['avg_price_czk']) ?> Kč). Use upcoming repair schedule to negotiate closer to benchmark.
        </li>
      <?php elseif ($market && $market['price_vs_market_pct'] < -5): ?>
        <li>
          <strong>Price Context:</strong> Asking price is <span style="color:var(--success)"><?= abs($market['price_vs_market_pct']) ?>% below</span> regional market average. Verify maintenance records and vehicle title to rule out unaddressed mechanical issues.
        </li>
      <?php endif; ?>
      <li>
        <strong>Verification Checklist:</strong> Verify VIN title history, check for oil leaks around common gasket points, and listen for timing chain/belt chatter during cold startup.
      </li>
    </ul>
  </div>

  <!-- Year-by-Year Cost Projection Schedule -->
  <div class="u-mb-5">
    <h2>Year-by-Year Projected Maintenance Timeline</h2>
    <p class="text-sm text-secondary u-mb-3">
      Deterministic schedule from current odometer (<?= number_format($car['mileage_km']) ?> km) to 200,000 km at standard 15,000 km/year pace.
    </p>

    <?php if (empty($proj['by_year'])): ?>
      <div class="surface" style="padding:var(--space-4)">
        <p class="tag tag--success">Zero major high-cost maintenance items projected before 200,000 km.</p>
      </div>
    <?php else: ?>
      <?php $maxCost = max(array_column($proj['by_year'], 'year_total_czk') ?: [1]); ?>
      <div class="timeline u-mt-3">
        <?php foreach ($proj['by_year'] as $yr): ?>
          <?php
          $pct = $maxCost > 0 ? round(($yr['year_total_czk'] / $maxCost) * 100) : 0;
          $danger = array_filter($yr['items'], fn($it) => ($it['trigger_km'] - $car['mileage_km']) < 5000);
          $cls = !empty($danger) ? 'timeline__item--danger' : ($pct > 60 ? 'timeline__item--warning' : 'timeline__item--success');
          ?>
          <div class="timeline__item <?= $cls ?>">
            <div class="u-flex u-flex-between" style="align-items:baseline">
              <span class="timeline__year">Year <?= $yr['year'] ?> (approx. +<?= number_format($yr['year'] * 15000) ?> km)</span>
              <span class="timeline__cost"><?= number_format($yr['year_total_czk']) ?> Kč</span>
            </div>
            <div class="timeline__bar">
              <div class="timeline__bar-fill" style="width:<?= $pct ?>%"></div>
            </div>
            <ul class="timeline__list">
              <?php foreach ($yr['items'] as $it): ?>
                <li class="timeline__list-item">
                  <span class="timeline__list-item-part">
                    <strong><?= htmlspecialchars($it['part']) ?></strong>
                    <span class="text-xs text-tertiary">(<?= htmlspecialchars($it['category']) ?> · <?= $it['difficulty'] ?? 'shop' ?>)</span>
                  </span>
                  <span class="text-tertiary u-text-mono"><?= number_format($it['cost_czk']) ?> Kč @ <?= number_format($it['trigger_km']) ?> km</span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Complete Parts Breakdown & Sourcing Matrix -->
  <div class="u-mb-5">
    <h2>Complete Failure & Sourcing Catalog</h2>
    <p class="text-sm text-secondary u-mb-3">
      Researched repair costs, labor hours, replacement difficulty, and sourcing links for all cataloged wear points.
    </p>

    <div class="surface surface--overflow-hidden">
      <table class="repair-table">
        <thead>
          <tr>
            <th>Part & Category</th>
            <th class="repair-table th--right">Trigger Mileage</th>
            <th class="repair-table th--right">Est. Cost</th>
            <th>Labor</th>
            <th>Difficulty</th>
            <th>Cost Trend</th>
            <th>Sourcing Options</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($repairs as $r): ?>
            <?php
            $kmLeft = $r['trigger_km'] - $car['mileage_km'];
            $urgencyCls = $kmLeft < 5000 ? 'tag--danger' : ($kmLeft < 15000 ? 'tag--warning' : '');
            ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($r['part']) ?></strong>
                <span class="text-xs text-tertiary" style="display:block"><?= htmlspecialchars($r['category'] ?? 'other') ?></span>
              </td>
              <td class="repair-table td--right u-text-mono">
                <?= number_format($r['trigger_km']) ?> km
                <span class="tag <?= $urgencyCls ?>" style="display:block;margin-top:2px;font-size:10px">
                  <?= $kmLeft < 0 ? 'overdue' : number_format($kmLeft) . ' km' ?>
                </span>
              </td>
              <td class="repair-table td--right u-text-mono">
                <strong><?= number_format($r['cost_czk']) ?> Kč</strong>
                <?php if (!empty($r['aftermarket_cost_czk'])): ?>
                  <span class="text-xs text-tertiary" style="display:block">Alt: <?= number_format($r['aftermarket_cost_czk']) ?> Kč</span>
                <?php endif; ?>
              </td>
              <td><?= $r['labor_hours'] ? $r['labor_hours'] . 'h' : '—' ?></td>
              <td><?= htmlspecialchars($r['difficulty'] ?? 'shop') ?></td>
              <td>
                <span class="text-xs"><?= htmlspecialchars($r['cost_trend'] ?? 'stable') ?></span>
              </td>
              <td class="text-xs">
                <?php if (!empty($r['source_urls'])): ?>
                  <?php foreach ($r['source_urls'] as $idx => $surl): ?>
                    <a href="<?= htmlspecialchars($surl) ?>" target="_blank" style="display:inline-block;margin-right:4px">
                      <?= htmlspecialchars(parse_url($surl, PHP_URL_HOST) ?? 'link') ?><?= $idx === 0 ? ' (cheapest)' : '' ?>
                    </a>
                  <?php endforeach; ?>
                <?php else: ?>
                  <span class="text-tertiary">Catalog estimate</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Report Metadata & Legal Verification -->
  <div class="surface" style="padding:var(--space-5);border-top:1px solid var(--border-strong)">
    <h4 style="margin-bottom:var(--space-2)">Immutable Snapshot Notice & Legal Disclaimer</h4>
    <p class="text-xs text-secondary u-mb-2">
      <?= htmlspecialchars($snap['disclaimer']) ?>
    </p>
    <div class="u-flex u-flex-between u-flex-wrap text-xs text-tertiary u-text-mono" style="gap:var(--space-2)">
      <span>Snapshot Version: <?= htmlspecialchars($snap['version']) ?></span>
      <span>Report ID: <?= htmlspecialchars($report['id']) ?></span>
      <span>Token Hash: <?= substr(hash('sha256', $report['access_token']), 0, 16) ?>...</span>
    </div>
  </div>
</div>

<style>
@media print {
  body { background: #fff !important; color: #000 !important; font-size: 12pt; }
  .site-header, .site-footer, .no-print, .btn-apply, .btn-secondary { display: none !important; }
  .surface { border: 1px solid #ccc !important; box-shadow: none !important; background: #fff !important; }
  .container { max-width: 100% !important; padding: 0 !important; }
  .report-wrapper { padding: 0; }
  a { text-decoration: none !important; color: #000 !important; }
  .timeline__item { page-break-inside: avoid; }
  .repair-table { font-size: 9pt; }
}
</style>

<?php
$content = ob_get_clean();
$title = 'Buyer Decision Report — ' . htmlspecialchars($car['year'] . ' ' . $car['make'] . ' ' . $car['model']);
require __DIR__ . '/layout.php';
