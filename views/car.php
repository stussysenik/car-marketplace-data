<?php ob_start(); ?>

<a href="/" class="text-sm text-tertiary u-mb-5" style="display:inline-block">← all cars</a>

<!-- Header -->
<div class="detail-header surface">
  <div class="u-flex u-flex-between u-flex-wrap" style="gap:var(--space-4)">
    <div class="u-flex u-gap-4">
      <?= score_ring($car['longevity_score'], 'lg') ?>
      <div>
        <div class="u-flex u-gap-2" style="align-items:center;margin-bottom:var(--space-1)">
          <span class="text-sm"><?= (int)$car['year'] ?></span>
          <?php if ($car['timeless']): ?>
            <span class="tag tag--timeless">TIMELESS</span>
          <?php endif; ?>
        </div>
        <h1><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h1>
        <p class="text-secondary"><?= htmlspecialchars($car['trim'] ?? '') ?></p>
        <p class="text-sm u-mt-2">
          <?= number_format($car['mileage_km']) ?> km ·
          <?= $car['transmission'] ?> ·
          <?= $car['fuel'] ?>
          <?php if ($car['body_type']): ?> · <?= htmlspecialchars($car['body_type']) ?><?php endif; ?>
        </p>
        <?php if ($car['lat'] && $car['lng']): ?>
        <p class="text-xs text-tertiary u-mt-1">📍 <?= round($car['lat'], 4) ?>, <?= round($car['lng'], 4) ?></p>
        <?php endif; ?>
      </div>
    </div>
    <div class="u-text-right">
      <div class="detail-stat__label u-mt-2">asking</div>
      <div style="font-family:var(--font-mono);font-size:var(--font-size-3xl);font-weight:600"><?= number_format($car['price_czk']) ?> Kč</div>
      <?php if ($car['market']): ?>
        <div class="u-mt-2">
          <span class="badge <?= $car['market']['price_vs_market_pct'] > 5 ? 'badge--above' : ($car['market']['price_vs_market_pct'] < -5 ? 'badge--below' : 'badge--market') ?>">
            <?= $car['market']['price_vs_market_pct'] > 0 ? '+' : '' ?><?= $car['market']['price_vs_market_pct'] ?>%
          </span>
          <span class="text-xs text-tertiary">market avg <?= number_format($car['market']['avg_price_czk']) ?> Kč</span>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php
  $tco = $car['price_czk'] + $projection['total_remaining_czk'];
  $pricePct = $tco > 0 ? round(($car['price_czk'] / $tco) * 100) : 0;
  $repairPct = 100 - $pricePct;
  ?>
  <div class="detail-stats">
    <div class="detail-stat detail-stat--highlight">
      <div class="detail-stat__label">Total cost to 200k</div>
      <div class="detail-stat__value" style="font-size:var(--font-size-3xl)"><?= number_format($tco) ?> Kč</div>
      <div class="tco-breakdown u-mt-2">
        <div class="tco-breakdown__bar">
          <div class="tco-breakdown__segment tco-breakdown__segment--price" style="width:<?= $pricePct ?>%"></div>
          <div class="tco-breakdown__segment tco-breakdown__segment--repair" style="width:<?= $repairPct ?>%"></div>
        </div>
        <div class="u-flex u-flex-between text-xs u-mt-1">
          <span class="text-secondary">asking <?= number_format($car['price_czk']) ?> Kč (<?= $pricePct ?>%)</span>
          <span class="text-tertiary">repairs <?= number_format($projection['total_remaining_czk']) ?> Kč (<?= $repairPct ?>%)</span>
        </div>
      </div>
    </div>
    <div class="detail-stat">
      <div class="detail-stat__label">Repairs/yr</div>
      <div class="detail-stat__value"><?= number_format($car['avg_annual_repair_czk']) ?> Kč</div>
    </div>
    <div class="detail-stat">
      <div class="detail-stat__label">Cost to 200k</div>
      <div class="detail-stat__value"><?= number_format($projection['total_remaining_czk']) ?> Kč</div>
    </div>
    <div class="detail-stat">
      <div class="detail-stat__label">km to 200k</div>
      <div class="detail-stat__value"><?= number_format($projection['km_remaining']) ?></div>
    </div>
  </div>
</div>

<?php if ($car['timeless']): ?>
<div class="surface surface--callout u-mb-5">
  <p class="text-sm text-body">
    <strong>Why it's timeless:</strong>
    <?= htmlspecialchars($car['timeless_note'] ?? '') ?>
  </p>
</div>
<?php endif; ?>

<!-- Repair items -->
<div class="u-mb-5" x-data="{ expanded: null }">
  <h2>Common failures</h2>
  <div class="surface surface--overflow-hidden u-mt-3">
    <table class="repair-table">
      <thead>
        <tr>
          <th>Part</th>
          <th class="repair-table th--right">Trigger @</th>
          <th class="repair-table th--right">Cost</th>
          <th>Urgency</th>
          <th>Category</th>
          <th>Source</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($car['common_failures'] as $i => $fl): ?>
          <?php
          $kmLeft = $fl['trigger_km'] - $car['mileage_km'];
          $urgencyCls = $kmLeft < 5000 ? 'tag--danger' : ($kmLeft < 15000 ? 'tag--warning' : '');
          $urgencyLabel = $kmLeft < 0 ? 'due' : ($kmLeft < 5000 ? 'soon' : ($kmLeft < 15000 ? 'approaching' : 'later'));
          ?>
          <tr @click="expanded = (expanded === <?= $i ?> ? null : <?= $i ?>)" style="cursor:pointer">
            <td><strong><?= htmlspecialchars($fl['part']) ?></strong></td>
            <td class="repair-table td--right"><?= number_format($fl['trigger_km']) ?> km</td>
            <td class="repair-table td--right"><?= number_format($fl['cost_czk']) ?> Kč</td>
            <td><span class="tag <?= $urgencyCls ?>"><?= $kmLeft < 0 ? 'overdue' : number_format($kmLeft) . ' km left' ?></span></td>
            <td><span class="tag"><?= htmlspecialchars($fl['category'] ?? 'other') ?></span></td>
            <td><?= !empty($fl['source_urls']) ? '<a href="' . htmlspecialchars($fl['source_urls'][0]) . '" target="_blank" class="text-xs" @click.stop>source →</a>' : '—' ?></td>
          </tr>
          <tr x-show="expanded === <?= $i ?>" style="display:none">
            <td colspan="6" style="padding:0">
              <div class="repair-detail" @click.stop>
                <div class="repair-detail__grid">
                  <div>
                    <div class="repair-detail__label">Category</div>
                    <div class="repair-detail__value"><?= htmlspecialchars($fl['category'] ?? 'other') ?></div>
                  </div>
                  <?php if ($fl['labor_hours']): ?>
                  <div>
                    <div class="repair-detail__label">Labor</div>
                    <div class="repair-detail__value"><?= $fl['labor_hours'] ?>h</div>
                  </div>
                  <?php endif; ?>
                  <?php if ($fl['difficulty']): ?>
                  <div>
                    <div class="repair-detail__label">Difficulty</div>
                    <div class="repair-detail__value"><?= htmlspecialchars($fl['difficulty']) ?></div>
                  </div>
                  <?php endif; ?>
                  <?php if ($fl['cost_trend']): ?>
                  <div>
                    <div class="repair-detail__label">Trend</div>
                    <div class="repair-detail__value"><?= htmlspecialchars($fl['cost_trend']) ?></div>
                  </div>
                  <?php endif; ?>
                </div>
                <?php if (!empty($fl['source_urls'])): ?>
                  <div class="repair-detail__label u-mb-2">Sources</div>
                  <ul class="source-list">
                    <?php foreach ($fl['source_urls'] as $j => $url): ?>
                      <li class="<?= $j === 0 ? 'cheapest' : '' ?>">
                        <a href="<?= htmlspecialchars($url) ?>" target="_blank"><?= htmlspecialchars(parse_url($url, PHP_URL_HOST) ?? 'source') ?></a>
                        <?= $j === 0 ? '← cheapest' : '' ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
                <?php if ($fl['aftermarket_cost_czk'] || $fl['used_cost_czk']): ?>
                  <div class="repair-detail__label u-mt-3 u-mb-2">Alternatives</div>
                  <div class="u-flex u-gap-3">
                    <?php if ($fl['aftermarket_cost_czk']): ?>
                      <span class="text-sm">Aftermarket: <?= number_format($fl['aftermarket_cost_czk']) ?> Kč</span>
                    <?php endif; ?>
                    <?php if ($fl['used_cost_czk']): ?>
                      <span class="text-sm">Used: <?= number_format($fl['used_cost_czk']) ?> Kč</span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Cost projection -->
<div id="projection-container" class="u-mb-5" x-data="{ open: true }">
  <div class="u-flex u-flex-between u-mb-3">
    <h2>Cost projection to 200,000 km</h2>
    <button @click="open = !open" type="button" class="btn-toggle">
      <span x-text="open ? 'hide' : 'show'"></span>
    </button>
  </div>

  <p class="text-sm u-mb-4">
    From <?= number_format($car['mileage_km']) ?> km, at
    <input type="number" name="annual_km" value="<?= $annual_km ?>" step="1000" min="1000"
           class="annual-km-input"
           hx-get="<?= site_url('/car.php?id=' . urlencode($car['id'])) ?>"
           hx-trigger="change delay:200ms"
           hx-target="#projection-container"
           hx-select="#projection-container"
           hx-swap="outerHTML">
    km/yr → <?= $projection['years_to_target'] ?> years to 200k.
  </p>

  <div x-show="open">
    <?php if (empty($projection['by_year'])): ?>
      <p class="tag tag--success" style="display:inline-block">No major failures expected before 200k. Buy it.</p>
    <?php endif; ?>
    <?php
    // Find the max year cost for bar scaling
    $maxYearCost = max(array_column($projection['by_year'], 'year_total_czk') ?: [1]);
    ?>
    <div class="timeline u-mt-3">
      <?php foreach ($projection['by_year'] as $yr): ?>
        <?php
        $pct = $maxYearCost > 0 ? round(($yr['year_total_czk'] / $maxYearCost) * 100) : 0;
        $dangerItems = array_filter($yr['items'], fn($it) => ($it['trigger_km'] - $car['mileage_km']) < 5000);
        $cls = !empty($dangerItems) ? 'timeline__item--danger' : ($pct > 60 ? 'timeline__item--warning' : 'timeline__item--success');
        ?>
        <div class="timeline__item <?= $cls ?>">
          <div class="u-flex u-flex-between" style="align-items:baseline">
            <span class="timeline__year">year <?= $yr['year'] ?></span>
            <span class="timeline__cost"><?= number_format($yr['year_total_czk']) ?> Kč</span>
          </div>
          <div class="timeline__bar">
            <div class="timeline__bar-fill" style="width:<?= $pct ?>%"></div>
          </div>
          <ul class="timeline__list">
            <?php foreach ($yr['items'] as $it): ?>
              <li class="timeline__list-item">
                <span class="timeline__list-item-part"><?= htmlspecialchars($it['part']) ?></span>
                <span class="text-tertiary"><?= number_format($it['trigger_km']) ?> km</span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Similar cars -->
<div class="u-mb-5">
  <h2>Similar cars <span class="text-sm" style="font-weight:400;color:var(--text-tertiary)">(cost-to-own + price tier + proximity)</span></h2>
  <div class="similar-grid u-mt-3">
    <?php foreach ($similar as $s): ?>
      <?php $sc = $s['car']; ?>
      <a href="<?= site_url('/car.php?id=' . urlencode($sc['id'])) ?>" class="similar-card">
        <div class="u-flex u-flex-center u-gap-2 u-mb-2">
          <div class="text-xs text-tertiary"><?= (int)$sc['year'] ?></div>
          <?= score_ring($sc['longevity_score'], 'sm') ?>
        </div>
        <div class="similar-card__title"><?= htmlspecialchars($sc['make'] . ' ' . $sc['model']) ?></div>
        <div class="similar-card__meta text-sm text-secondary">
          <?= number_format($sc['price_czk']) ?> Kč · <?= number_format($sc['avg_annual_repair_czk']) ?> Kč/yr
        </div>
        <div class="u-flex u-flex-between text-sm u-mt-2">
          <span class="text-secondary"><?= $sc['transmission'] ?> · <?= $sc['fuel'] ?></span>
        </div>
        <div class="similar-card__score u-mt-2">
          <span class="text-tertiary">similarity <?= $s['score'] ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- API callout -->
<div class="surface surface--api-callout">
  <div class="api-callout-label">API</div>
  <code class="text-sm u-text-mono" style="color:var(--text)">GET <?= site_url('/api/car.php?id=' . urlencode($car['id'])) ?></code>
</div>

<?php
$content = ob_get_clean();
$title = htmlspecialchars($car['make'] . ' ' . $car['model']) . ' — Timeless';
require __DIR__ . '/layout.php';
