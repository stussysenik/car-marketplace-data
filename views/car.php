<?php
ob_start();
$atomic = get_atomic_properties($car);
$rating = get_deal_rating($car);

$prevUrl = site_url('/car.php?id=' . urlencode($prevCar['id']));
$nextUrl = site_url('/car.php?id=' . urlencode($nextCar['id']));
?>

<!-- Continuous Browsing Top Navigation Bar (with keyboard shortcuts) -->
<div class="u-flex u-flex-between u-flex-wrap u-gap-2 u-mb-4" style="align-items:center" x-data="timelessState({})"
>

  <!-- Left: Prev Car Arrow -->
  <a href="<?= $prevUrl ?>" data-prev-car class="btn-browse-nav" title="Previous vehicle (Press Left Arrow key or K)">
    <span class="btn-browse-nav__arrow">‹</span>
    <span class="btn-browse-nav__label">#<?= sprintf('%02d', ($carRank > 1 ? $carRank - 1 : $totalCars)) ?> <?= htmlspecialchars($prevCar['make'] . ' ' . $prevCar['model']) ?></span>
  </a>

  <!-- Center: Rank & Keyboard Hint -->
  <div class="u-flex u-flex-center u-gap-2">
    <a href="/" class="text-xs text-tertiary" style="text-decoration:underline">← Feed</a>
    <span class="item-rank-num" style="font-size:12px;padding:3px 8px">#<?= sprintf('%02d', $carRank) ?> of <?= $totalCars ?></span>
    <span class="text-xs text-tertiary" title="You can press Left/Right Arrow keys on your keyboard to browse vehicles continuous">⌨️ Use ← / → to browse</span>
  </div>

  <!-- Right: Next Car Arrow & Save Pick -->
  <div class="u-flex u-flex-center u-gap-2">
    <button type="button" data-save-car class="btn-star-pick" :class="isSaved('<?= htmlspecialchars($car['id']) ?>') ? 'btn-star-pick--active' : ''" @click="toggleSave('<?= htmlspecialchars($car['id']) ?>')" title="Save pick (S)">
      <span x-text="isSaved('<?= htmlspecialchars($car['id']) ?>') ? '★ Saved' : '☆ Save'"></span>
    </button>

    <a href="<?= $nextUrl ?>" data-next-car class="btn-browse-nav btn-browse-nav--next" title="Next vehicle (Press Right Arrow key or J)">
      <span class="btn-browse-nav__label">#<?= sprintf('%02d', ($carRank < $totalCars ? $carRank + 1 : 1)) ?> <?= htmlspecialchars($nextCar['make'] . ' ' . $nextCar['model']) ?></span>
      <span class="btn-browse-nav__arrow">›</span>
    </a>
  </div>
</div>

<!-- Header -->
<div class="detail-header surface surface--overflow-hidden u-mb-5">
  <div class="detail-media" x-data='timelessGallery(<?= json_encode($car['media'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>
    <div class="detail-hero" role="region" aria-label="Vehicle images">
      <template x-if="current()">
        <img :src="current().media_url" alt="<?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?> vehicle image" loading="eager">
      </template>
      <template x-if="!current()">
        <div class="detail-hero__placeholder" aria-label="No vehicle image available"><?= htmlspecialchars(mb_substr($car['make'], 0, 1) . mb_substr($car['model'], 0, 1)) ?></div>
      </template>
      <span class="detail-hero__provenance" x-text="current()?.provenance === 'advert' ? 'ADVERT' : (current() ? 'REFERENCE' : 'NO IMAGE')"></span>
      <span class="detail-hero__rank-badge">#<?= sprintf('%02d', $carRank) ?></span>
      <button type="button" data-gallery-prev class="detail-media__nav detail-media__nav--prev" @click="move(-1)" :disabled="media.length < 2" aria-label="Previous image">‹</button>
      <button type="button" data-gallery-next class="detail-media__nav detail-media__nav--next" @click="move(1)" :disabled="media.length < 2" aria-label="Next image">›</button>
    </div>
    <div class="detail-media__rail" x-show="media.length > 1" aria-label="Choose vehicle image">
      <template x-for="(item, itemIndex) in media" :key="item.media_url + itemIndex">
        <button type="button" class="detail-media__thumb" :class="index === itemIndex ? 'detail-media__thumb--active' : ''" @click="select(itemIndex)" :aria-label="'Show image ' + (itemIndex + 1)" :aria-current="index === itemIndex ? 'true' : 'false'"><img :src="item.media_url" alt="" loading="lazy"></button>
      </template>
    </div>
  </div>
  
  <div class="detail-header__inner">
    <div class="u-flex u-flex-between u-flex-wrap" style="gap:var(--space-4)">
      <div class="u-flex u-gap-4">
        <?= score_ring($car['longevity_score'], 'lg') ?>
        <div>
          <div class="u-flex u-gap-2" style="align-items:center;margin-bottom:var(--space-1)">
            <span class="text-sm u-text-mono" style="font-weight:600"><?= (int)$car['year'] ?></span>
            <?php if ($car['timeless']): ?>
              <span class="tag tag--timeless">TIMELESS</span>
            <?php endif; ?>
            <span class="tag <?= $rating['badge_class'] ?>"><?= htmlspecialchars($rating['label']) ?></span>
            <span class="tag tag--neutral">SIMPLICITY <?= $atomic['simplicity_score'] ?>/10</span>
          </div>
          <h1><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h1>
          <p class="text-secondary"><?= htmlspecialchars($car['trim'] ?? '') ?> · <span class="u-text-mono"><?= htmlspecialchars($atomic['engine']) ?></span></p>
          <p class="text-sm u-mt-2">
            <?= number_format($car['mileage_km']) ?> km ·
            <?= $car['transmission'] ?> ·
            <?= $car['fuel'] ?>
            <?php if ($car['body_type']): ?> · <?= htmlspecialchars(ucfirst($car['body_type'])) ?><?php endif; ?>
          </p>
          <?php if ($car['lat'] && $car['lng']): ?>
          <p class="text-xs text-tertiary u-mt-1">📍 <?= htmlspecialchars($car['location_name'] ?? 'Czech Republic') ?> (<?= round($car['lat'], 4) ?>, <?= round($car['lng'], 4) ?>)</p>
          <?php endif; ?>
        </div>
      </div>
      
      <div class="u-text-right">
        <div class="detail-stat__label u-mt-2">asking price</div>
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
  </div><!-- /detail-header__inner -->

  <?php
  $tco = $car['price_czk'] + $projection['total_remaining_czk'];
  $pricePct = $tco > 0 ? round(($car['price_czk'] / $tco) * 100) : 0;
  $repairPct = 100 - $pricePct;
  ?>
  <div class="detail-stats">
    <div class="detail-stat detail-stat--highlight">
      <div class="detail-stat__label">Total cost of ownership to 200k</div>
      <div class="detail-stat__value" style="font-size:var(--font-size-3xl)"><?= number_format($tco) ?> Kč</div>
      <div class="tco-breakdown u-mt-2">
        <div class="tco-breakdown__bar">
          <div class="tco-breakdown__segment tco-breakdown__segment--price" style="width:<?= $pricePct ?>%"></div>
          <div class="tco-breakdown__segment tco-breakdown__segment--repair" style="width:<?= $repairPct ?>%"></div>
        </div>
        <div class="u-flex u-flex-between text-xs u-mt-1">
          <span class="text-secondary">asking <?= number_format($car['price_czk']) ?> Kč (<?= $pricePct ?>%)</span>
          <span class="text-tertiary">repairs to 200k <?= number_format($projection['total_remaining_czk']) ?> Kč (<?= $repairPct ?>%)</span>
        </div>
      </div>
    </div>
    <div class="detail-stat">
      <div class="detail-stat__label">Annual Upkeep</div>
      <div class="detail-stat__value"><?= number_format($car['avg_annual_repair_czk']) ?> Kč/yr</div>
    </div>
    <div class="detail-stat">
      <div class="detail-stat__label">Repairs to 200k</div>
      <div class="detail-stat__value"><?= number_format($projection['total_remaining_czk']) ?> Kč</div>
    </div>
    <div class="detail-stat">
      <div class="detail-stat__label">Distance to 200k</div>
      <div class="detail-stat__value"><?= number_format($projection['km_remaining']) ?> km</div>
    </div>
  </div>
</div>

<!-- Paywall & Deal Closer Action Panel -->
<div class="deal-action-panel surface u-mb-5" x-data="timelessState({ email: '', loading: false })">
  <div class="deal-action-panel__header u-flex u-flex-between u-flex-wrap u-gap-3" style="align-items:center">
    <div>
      <div class="u-flex u-gap-2 u-mb-1" style="align-items:center">
        <span class="tag tag--timeless">PAYWALL & DECISION REPORT</span>
        <span class="text-xs text-secondary"><?= htmlspecialchars($rating['summary']) ?></span>
      </div>
      <h3 style="margin:0;font-size:var(--font-size-xl)">Get the Official Buyer Decision Report</h3>
    </div>
    <?php if (!empty($car['source_url'])): ?>
    <a href="<?= htmlspecialchars($car['source_url']) ?>" target="_blank" rel="noopener" class="btn-source">
      View Original Advert Listing ↗
    </a>
    <?php endif; ?>
  </div>

  <div class="deal-action-panel__grid u-mt-4">
    <!-- Left: Report purchase form -->
    <div class="deal-action-card">
      <div class="u-flex u-flex-between u-flex-wrap u-gap-2 u-mb-3" style="align-items:baseline">
        <strong>One-time purchase</strong>
        <span class="u-text-mono" style="font-size:var(--font-size-xl);color:var(--accent)">299 Kč</span>
      </div>
      <p class="text-sm text-secondary u-mb-3">
        Get the frozen 200k maintenance forecast, price context, inspection checklist, and negotiation leverage for this exact listing.
      </p>
      <form action="/checkout" method="POST" @submit="loading = true">
        <input type="hidden" name="car_id" value="<?= htmlspecialchars($car['id']) ?>">
        <div class="u-flex u-gap-2">
          <input type="email" name="email" required placeholder="buyer@example.com" x-model="email" style="flex:1;padding:var(--space-2) var(--space-3);border:1px solid var(--border-strong);border-radius:var(--radius);background:var(--bg);color:var(--text);font-family:var(--font-sans);font-size:var(--font-size-sm)">
          <button type="submit" class="btn-apply" :disabled="loading" style="cursor:pointer;white-space:nowrap;padding:var(--space-2) var(--space-4)">
            <span x-show="!loading">Get the report →</span>
            <span x-show="loading">Preparing…</span>
          </button>
        </div>
      </form>
      <div class="text-xs text-tertiary u-mt-2 u-flex u-flex-between">
        <span>🔒 Hosted checkout · receipt by email</span>
        <span>📄 Print / save as PDF</span>
    </div>

    <!-- Right: Buyer negotiation leverage summary -->
    <div class="deal-action-card deal-action-card--leverage">
      <div class="deal-action-card__title">🎯 Buyer Negotiation Leverage Points</div>
      <ul class="leverage-list u-mt-2 text-xs">
        <?php foreach (array_slice($car['common_failures'], 0, 3) as $f): ?>
        <li>
          <strong><?= htmlspecialchars($f['part']) ?></strong>: trigger mileage @ <?= number_format($f['trigger_km']) ?> km. Deduct ~<?= number_format($f['cost_czk']) ?> Kč if service history is unverified.
        </li>
        <?php endforeach; ?>
      </ul>
      <div class="text-xs text-tertiary u-mt-2">
        Average expected annual upkeep: <strong class="u-text-mono" style="color:var(--text)"><?= number_format($car['avg_annual_repair_czk']) ?> Kč/yr</strong>
      </div>
    </div>
  </div>
</div>

<!-- Atomic Powertrain & Engineering Matrix -->
<div class="surface u-mb-5" style="padding:var(--space-5);border:1px solid var(--border)">
  <div class="u-flex u-flex-between u-flex-wrap u-mb-4" style="align-items:baseline">
    <h2>Atomic Powertrain & Platform Specification</h2>
    <span class="text-xs text-tertiary">Deterministic reliability blueprint</span>
  </div>

  <div class="atomic-grid">
    <div class="atomic-item">
      <span class="atomic-item__label">Engine Architecture</span>
      <span class="atomic-item__value u-text-mono"><?= htmlspecialchars($atomic['engine']) ?></span>
    </div>
    <div class="atomic-item">
      <span class="atomic-item__label">Valvetrain / Timing</span>
      <span class="atomic-item__value"><?= htmlspecialchars($atomic['timing']) ?></span>
    </div>
    <div class="atomic-item">
      <span class="atomic-item__label">Fuel Induction</span>
      <span class="atomic-item__value"><?= htmlspecialchars($atomic['induction']) ?></span>
    </div>
    <div class="atomic-item">
      <span class="atomic-item__label">Transmission Spec</span>
      <span class="atomic-item__value"><?= htmlspecialchars($atomic['transmission']) ?></span>
    </div>
    <div class="atomic-item">
      <span class="atomic-item__label">Drivetrain Layout</span>
      <span class="atomic-item__value"><?= htmlspecialchars($atomic['drivetrain']) ?></span>
    </div>
    <div class="atomic-item">
      <span class="atomic-item__label">DIY Maintenance Accessibility</span>
      <span class="atomic-item__value u-text-mono"><?= $atomic['diy_score'] ?> / 10 index</span>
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

<!-- Repair items (grouped by category) -->
<div class="u-mb-5" x-data="timelessState({ expanded: null, tab: '<?= htmlspecialchars(array_key_first($failure_groups)) ?>' })">
  <h2>Common Component Cycles & Failure Triggers</h2>
  <p class="text-sm text-secondary u-mb-3">Researched Prague replacement intervals and part pricing.</p>

  <div class="parts-tabs u-mt-3">
    <?php foreach ($failure_groups as $cat => $items): ?>
    <button type="button"
            class="parts-tabs__btn <?= $cat === array_key_first($failure_groups) ? 'parts-tabs__btn--active' : '' ?>"
            :class="tab === '<?= htmlspecialchars($cat) ?>' ? 'parts-tabs__btn--active' : ''"
            @click="setField('tab', '<?= htmlspecialchars($cat) ?>'); setField('expanded', null)">
      <?= htmlspecialchars($cat) ?>
      <span class="parts-tabs__count"><?= count($items) ?></span>
    </button>
    <?php endforeach; ?>
  </div>

  <?php foreach ($failure_groups as $cat => $items): ?>
  <div x-show="tab === '<?= htmlspecialchars($cat) ?>'" class="surface surface--overflow-hidden">
    <div class="repair-table-wrap">
    <table class="repair-table">
      <thead>
        <tr>
          <th>Component</th>
          <th class="repair-table th--right">Trigger @</th>
          <th class="repair-table th--right">Cost</th>
          <th>Urgency</th>
          <th>Sourcing & Citations</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $fl): ?>
        <?php
        $i = $fl['_i'];
        $kmLeft = $fl['trigger_km'] - $car['mileage_km'];
        $urgencyCls = $kmLeft < 5000 ? 'tag--danger' : ($kmLeft < 15000 ? 'tag--warning' : '');
        $srcs = $fl['source_urls'] ?? [];
        $citationPills = '';
        if (!empty($srcs)) {
            foreach ($srcs as $sIdx => $sUrl) {
                $label = str_contains($sUrl, 'autodoc') ? 'Autodoc OE' : (str_contains($sUrl, 'tuv') ? 'TÜV 2025' : 'Enthusiast TS');
                $citationPills .= '<a href="' . htmlspecialchars($sUrl) . '" target="_blank" rel="noopener" class="citation-pill" @click.stop title="Verify source link">[' . ($sIdx + 1) . ' ' . $label . ']</a> ';
            }
        } else {
            $citationPills = '<span class="text-tertiary text-xs">Internal DB</span>';
        }
        ?>
        <tr @click="toggleRepair(<?= $i ?>)" style="cursor:pointer">
          <td><strong><?= htmlspecialchars($fl['part']) ?></strong></td>
          <td class="repair-table td--right u-text-mono"><?= number_format($fl['trigger_km']) ?> km</td>
          <td class="repair-table td--right u-text-mono"><?= number_format($fl['cost_czk']) ?> Kč</td>
          <td><span class="tag <?= $urgencyCls ?>"><?= $kmLeft < 0 ? 'overdue' : number_format($kmLeft) . ' km left' ?></span></td>
          <td><div class="u-flex u-flex-wrap u-gap-1"><?= $citationPills ?></div></td>
        </tr>
        <tr x-show="expanded === <?= $i ?>" style="display:none">
          <td colspan="5" style="padding:0">
            <div class="repair-detail" @click.stop>
              <div class="repair-detail__grid">
                <div>
                  <div class="repair-detail__label">Category</div>
                  <div class="repair-detail__value"><?= htmlspecialchars($fl['category'] ?? 'other') ?></div>
                </div>
                <?php if ($fl['labor_hours']): ?>
                <div>
                  <div class="repair-detail__label">Labor Estimate</div>
                  <div class="repair-detail__value"><?= $fl['labor_hours'] ?> hours</div>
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
                  <div class="repair-detail__label">Price Trend</div>
                  <div class="repair-detail__value"><?= htmlspecialchars($fl['cost_trend']) ?></div>
                </div>
                <?php endif; ?>
              </div>
              <?php if (!empty($srcs)): ?>
              <div class="u-mt-3">
                <div class="repair-detail__label u-mb-1">Perplexity Verified Sources</div>
                <div class="text-xs text-secondary u-flex u-flex-wrap u-gap-2">
                  <?php foreach ($srcs as $sIdx => $sUrl): ?>
                    <a href="<?= htmlspecialchars($sUrl) ?>" target="_blank" rel="noopener" class="citation-source-link">
                      ↗ Source [<?= $sIdx + 1 ?>]: <?= htmlspecialchars($sUrl) ?>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endif; ?>
              <?php if ($fl['aftermarket_cost_czk'] || $fl['used_cost_czk']): ?>
                <div class="repair-detail__label u-mt-3 u-mb-2">Sourcing Alternatives</div>
                <div class="u-flex u-gap-3">
                  <?php if ($fl['aftermarket_cost_czk']): ?>
                    <span class="text-sm">Aftermarket Brand: <strong class="u-text-mono"><?= number_format($fl['aftermarket_cost_czk']) ?> Kč</strong></span>
                  <?php endif; ?>
                  <?php if ($fl['used_cost_czk']): ?>
                    <span class="text-sm">Tested OEM Used: <strong class="u-text-mono"><?= number_format($fl['used_cost_czk']) ?> Kč</strong></span>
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
  <?php endforeach; ?>
</div>

<!-- Cost projection -->
<div id="projection-container" class="u-mb-5" x-data="timelessState({ open: true })">
  <div class="u-flex u-flex-between u-mb-3">
    <h2>Year-by-Year Cost Projection to 200,000 km</h2>
    <button @click="toggleField('open')" type="button" class="btn-toggle">
      <span x-text="open ? 'hide' : 'show'"></span>
    </button>
  </div>

  <p class="text-sm u-mb-4">
    From <?= number_format($car['mileage_km']) ?> km, assuming annual mileage of
    <input type="number" name="annual_km" value="<?= $annual_km ?>" step="1000" min="1000"
           class="annual-km-input"
           hx-get="<?= site_url('/car.php?id=' . urlencode($car['id'])) ?>"
           hx-trigger="change delay:200ms"
           hx-target="#projection-container"
           hx-select="#projection-container"
           hx-swap="outerHTML">
    km/yr → <strong><?= $projection['years_to_target'] ?> years</strong> to reach 200,000 km.
  </p>

  <div x-show="open">
    <?php if (empty($projection['by_year'])): ?>
      <p class="tag tag--success" style="display:inline-block">No major failures expected before 200k. Buy it.</p>
    <?php endif; ?>
    <?php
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
            <span class="timeline__year">Year <?= $yr['year'] ?></span>
            <span class="timeline__cost u-text-mono"><?= number_format($yr['year_total_czk']) ?> Kč</span>
          </div>
          <div class="timeline__bar">
            <div class="timeline__bar-fill" style="width:<?= $pct ?>%"></div>
          </div>
          <ul class="timeline__list">
            <?php foreach ($yr['items'] as $it): ?>
              <li class="timeline__list-item">
                <span class="timeline__list-item-part"><?= htmlspecialchars($it['part']) ?></span>
                <span class="text-tertiary u-text-mono"><?= number_format($it['trigger_km']) ?> km</span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Similar Deals & Connected Knowledge -->
<div class="u-mb-5">
  <div class="u-flex u-flex-between u-flex-wrap u-mb-3" style="align-items:baseline">
    <h2>Similar Market Alternatives & Connected Snipes</h2>
    <span class="text-xs text-tertiary">Ranked by atomic ownership similarity</span>
  </div>

  <div class="similar-grid u-mt-3">
    <?php foreach ($similar as $s): ?>
      <?php 
      $sc = $s['car']; 
      $scAtomic = get_atomic_properties($sc);
      $scImg = $sc['image_url'] ?? '';
      $scInitials = htmlspecialchars(mb_substr($sc['make'], 0, 1) . mb_substr(explode(' ', $sc['model'])[0] ?? '', 0, 1));
      ?>
      <a href="<?= site_url('/car.php?id=' . urlencode($sc['id'])) ?>" class="similar-card surface--hover">
        <div class="similar-card__img-wrap">
          <?php if ($scImg): ?>
            <img src="<?= htmlspecialchars($scImg) ?>" alt="" loading="lazy" class="similar-card__img">
          <?php else: ?>
            <div class="similar-card__img-placeholder"><?= $scInitials ?></div>
          <?php endif; ?>
          <span class="similar-card__match-badge"><?= $s['match_pct'] ?>% match</span>
          <span class="similar-card__score-badge"><?= score_ring($sc['longevity_score'], 'sm') ?></span>
        </div>

        <div class="similar-card__body">
          <div class="similar-card__title"><?= (int)$sc['year'] ?> <?= htmlspecialchars($sc['make'] . ' ' . $sc['model']) ?></div>
          <div class="text-xs text-secondary u-mb-2"><?= htmlspecialchars($sc['trim'] ?? '') ?> · <span class="u-text-mono"><?= htmlspecialchars($scAtomic['engine']) ?></span></div>
          
          <div class="u-flex u-flex-between text-xs u-mb-2">
            <span class="u-text-mono u-text-bold" style="font-size:var(--font-size-base)"><?= number_format($sc['price_czk']) ?> Kč</span>
            <span class="text-tertiary"><?= number_format($sc['avg_annual_repair_czk']) ?> Kč/yr</span>
          </div>

          <div class="u-flex u-gap-1 text-xs text-tertiary">
            <span class="tag tag--sm"><?= $sc['transmission'] ?></span>
            <span class="tag tag--sm"><?= $sc['fuel'] ?></span>
            <?php if ($s['price_diff'] != 0): ?>
              <span class="tag tag--sm <?= $s['price_diff'] < 0 ? 'tag--success' : '' ?>">
                <?= $s['price_diff'] < 0 ? '' : '+' ?><?= number_format($s['price_diff']) ?> Kč
              </span>
            <?php endif; ?>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- Continuous Inventory Browsing Jump Navigation -->
<div class="u-mb-5 surface" style="padding:var(--space-5);border:1px solid var(--border)">
  <div class="u-flex u-flex-between u-flex-wrap u-mb-3" style="align-items:center">
    <div class="text-xs text-tertiary u-text-mono" style="letter-spacing:0.05em">CONTINUOUS 208-VEHICLE DISCOVERY</div>
    <span class="text-xs text-secondary">Press <kbd class="mono" style="background:var(--surface-2);padding:1px 5px;border:1px solid var(--border)">←</kbd> or <kbd class="mono" style="background:var(--surface-2);padding:1px 5px;border:1px solid var(--border)">→</kbd> on keyboard</span>
  </div>

  <div class="browse-jump-grid">
    <a href="<?= $prevUrl ?>" class="browse-jump-card browse-jump-card--prev">
      <div class="browse-jump-card__arrow">‹</div>
      <div>
        <div class="text-xs text-tertiary">PREVIOUS VEHICLE (#<?= sprintf('%02d', ($carRank > 1 ? $carRank - 1 : $totalCars)) ?>)</div>
        <div class="u-text-bold u-mt-1"><?= (int)$prevCar['year'] ?> <?= htmlspecialchars($prevCar['make'] . ' ' . $prevCar['model']) ?></div>
        <div class="text-xs u-text-mono u-mt-1" style="color:var(--text-secondary)"><?= number_format($prevCar['price_czk']) ?> Kč · <?= number_format($prevCar['mileage_km']) ?> km</div>
      </div>
    </a>

    <a href="<?= $nextUrl ?>" class="browse-jump-card browse-jump-card--next">
      <div style="text-align:right">
        <div class="text-xs text-tertiary">NEXT VEHICLE (#<?= sprintf('%02d', ($carRank < $totalCars ? $carRank + 1 : 1)) ?>)</div>
        <div class="u-text-bold u-mt-1"><?= (int)$nextCar['year'] ?> <?= htmlspecialchars($nextCar['make'] . ' ' . $nextCar['model']) ?></div>
        <div class="text-xs u-text-mono u-mt-1" style="color:var(--text-secondary)"><?= number_format($nextCar['price_czk']) ?> Kč · <?= number_format($nextCar['mileage_km']) ?> km</div>
      </div>
      <div class="browse-jump-card__arrow">›</div>
    </a>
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
