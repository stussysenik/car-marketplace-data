<?php ob_start(); ?>

<a href="/" class="text-sm" style="color:var(--text-tertiary);display:inline-block;margin-bottom:var(--space-5)">← all cars</a>

<!-- Header -->
<div class="detail-header surface">
  <div class="u-flex u-flex-between u-flex-wrap" style="gap:var(--space-4)">
    <div>
      <div class="u-flex u-gap-3" style="align-items:center;margin-bottom:var(--space-2)">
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
      <p class="text-xs u-mt-1" style="color:var(--text-tertiary)">📍 <?= round($car['lat'], 4) ?>, <?= round($car['lng'], 4) ?></p>
      <?php endif; ?>
    </div>
    <div style="text-align:right">
      <div class="text-xs" style="color:var(--text-tertiary);text-transform:uppercase;letter-spacing:0.04em">asking</div>
      <div style="font-family:var(--font-mono);font-size:var(--font-size-3xl);font-weight:600"><?= number_format($car['price_czk']) ?> Kč</div>
      <?php if ($car['market']): ?>
        <div class="u-mt-2">
          <span class="badge <?= $car['market']['price_vs_market_pct'] > 5 ? 'badge--above' : ($car['market']['price_vs_market_pct'] < -5 ? 'badge--below' : 'badge--market') ?>">
            <?= $car['market']['price_vs_market_pct'] > 0 ? '+' : '' ?><?= $car['market']['price_vs_market_pct'] ?>%
          </span>
          <span class="text-xs" style="color:var(--text-tertiary)">            market avg <?= number_format($car['market']['avg_price_czk']) ?> Kč
          </span>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="detail-stats">
    <div class="detail-stat">
      <div class="detail-stat__label">Longevity</div>
      <div class="detail-stat__value" style="color:<?= score_color($car['longevity_score']) ?>"><?= $car['longevity_score'] ?></div>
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
      <div class="detail-stat__label">TCO to 200k</div>
      <div class="detail-stat__value"><?= number_format($car['price_czk'] + $projection['total_remaining_czk']) ?> Kč</div>
    </div>
    <div class="detail-stat">
      <div class="detail-stat__label">km to 200k</div>
      <div class="detail-stat__value"><?= number_format($projection['km_remaining']) ?></div>
    </div>
  </div>
</div>

<?php if ($car['timeless']): ?>
<div class="surface u-mb-5" style="padding:var(--space-4);border-left:2px solid var(--accent)">
  <p class="text-sm" style="color:var(--text)">
    <strong>Why it's timeless:</strong>
    <?= htmlspecialchars($car['timeless_note'] ?? '') ?>
  </p>
</div>
<?php endif; ?>

<!-- Repair items -->
<div class="u-mb-5">
  <h2>Common failures</h2>
  <div class="surface u-mt-3" style="overflow:hidden">
    <table class="repair-table">
      <thead>
        <tr>
          <th>Part</th>
          <th style="text-align:right">Trigger @</th>
          <th style="text-align:right">Cost</th>
          <th>Category</th>
          <th>Source</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($car['common_failures'] as $i => $fl): ?>
          <tr @click="document.getElementById('repair-<?= $i ?>').hidden = !document.getElementById('repair-<?= $i ?>').hidden" style="cursor:pointer">
            <td><strong><?= htmlspecialchars($fl['part']) ?></strong></td>
            <td style="text-align:right"><?= number_format($fl['trigger_km']) ?> km</td>
            <td style="text-align:right"><?= number_format($fl['cost_czk']) ?> Kč</td>
            <td><span class="tag"><?= htmlspecialchars($fl['category'] ?? 'other') ?></span></td>
            <td><?= !empty($fl['source_urls']) ? '<a href="' . htmlspecialchars($fl['source_urls'][0]) . '" target="_blank" class="text-xs">source →</a>' : '—' ?></td>
          </tr>
          <tr><td colspan="5" id="repair-<?= $i ?>" hidden>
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
                  <div class="repair-detail__value"><?= $fl['difficulty'] ?></div>
                </div>
                <?php endif; ?>
                <?php if ($fl['cost_trend']): ?>
                <div>
                  <div class="repair-detail__label">Trend</div>
                  <div class="repair-detail__value"><?= $fl['cost_trend'] ?></div>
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
          </td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Cost projection -->
<div class="u-mb-5" x-data="{ open: true }">
  <div class="u-flex u-flex-between" style="margin-bottom:var(--space-3)">
    <h2>Cost projection to 200,000 km</h2>
    <button @click="open = !open" class="text-sm" style="background:none;border:1px solid var(--border);padding:var(--space-1) var(--space-3);border-radius:var(--radius);cursor:pointer;color:var(--text-secondary)">
      <span x-text="open ? 'hide' : 'show'"></span>
    </button>
  </div>

  <p class="text-sm u-mb-3">
    From <?= number_format($car['mileage_km']) ?> km, at
    <input type="number" value="<?= $annual_km ?>" step="1000" min="1000"
           style="width:70px;font-family:var(--font-mono);padding:2px var(--space-2);border:1px solid var(--border);border-radius:var(--radius);background:var(--bg);color:var(--text)"
           onchange="window.location.href='<?= site_url('/car.php') ?>?id=<?= urlencode($car['id']) ?>&annual_km='+this.value">
    km/yr → <?= $projection['years_to_target'] ?> years to 200k.
  </p>

  <div x-show="open">
    <?php if (empty($projection['by_year'])): ?>
      <p class="tag tag--success" style="display:inline-block">No major failures expected before 200k. Buy it.</p>
    <?php endif; ?>
    <div class="u-flex u-flex-wrap u-gap-3">
      <?php foreach ($projection['by_year'] as $yr): ?>
        <div class="surface" style="padding:var(--space-4);flex:1;min-width:200px">
          <div class="u-flex u-flex-between u-mb-2">
            <span class="text-sm" style="color:var(--text-tertiary)">year <?= $yr['year'] ?></span>
            <span class="text-sm" style="font-weight:500"><?= number_format($yr['year_total_czk']) ?> Kč</span>
          </div>
          <ul style="list-style:none;padding:0">
            <?php foreach ($yr['items'] as $it): ?>
              <li class="text-sm u-flex u-flex-between" style="padding:var(--space-1) 0">
                <span style="color:var(--text-secondary)"><?= htmlspecialchars($it['part']) ?></span>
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
      <?php $sc = $s['car']; $scoreCol = score_color($sc['longevity_score']); ?>
      <a href="<?= site_url('/car.php?id=' . urlencode($sc['id'])) ?>" class="similar-card" style="text-decoration:none;color:inherit">
        <div class="text-xs" style="color:var(--text-tertiary)"><?= (int)$sc['year'] ?></div>
        <div style="font-size:var(--font-size-lg);font-weight:500;margin:var(--space-1) 0"><?= htmlspecialchars($sc['make'] . ' ' . $sc['model']) ?></div>
        <div class="similar-card__meta text-sm" style="color:var(--text-secondary)">
          <?= number_format($sc['price_czk']) ?> Kč · <?= number_format($sc['avg_annual_repair_czk']) ?> Kč/yr
        </div>
        <div class="u-flex u-flex-between text-sm u-mt-2">
          <span style="color:var(--text-secondary)"><?= $sc['transmission'] ?> · <?= $sc['fuel'] ?></span>
          <span style="color:<?= $scoreCol ?>;font-weight:600"><?= $sc['longevity_score'] ?></span>
        </div>
        <div class="similar-card__score u-mt-2">
          <span style="color:var(--text-tertiary)">similarity <?= $s['score'] ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- API callout -->
<div class="surface" style="padding:var(--space-4)">
  <div class="text-xs" style="color:var(--text-tertiary);margin-bottom:var(--space-1)">API</div>
  <code class="text-sm" style="font-family:var(--font-mono);color:var(--text)">GET <?= site_url('/api/car.php?id=' . urlencode($car['id'])) ?></code>
</div>

<?php
$content = ob_get_clean();
$title = htmlspecialchars($car['make'] . ' ' . $car['model']) . ' — Timeless';
require __DIR__ . '/layout.php';
