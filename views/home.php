<?php
/**
 * Home: live filterable feed. List view + gallery view toggle (Alpine).
 * Market context on every row. Scrape freshness in footer.
 */
ob_start();
?>

<section class="section--tight">
  <h1>Buy the car, not the repair bill.</h1>
  <p>Every car ranked by what it costs to keep alive to <strong>200,000 km</strong> — common failures, repair costs, longevity. Prague. Updated <?= time_ago($cars[0]['scraped_at'] ?? 'now') ?>.</p>
</section>

<!-- Filters + view toggle -->
<div x-data='{
  min_longevity: "<?= htmlspecialchars($f['min_longevity'] ?? '') ?>",
  max_price: "<?= htmlspecialchars($f['max_price'] ?? '') ?>",
  make: "<?= htmlspecialchars($f['make'] ?? '') ?>",
  transmission: "<?= htmlspecialchars($f['transmission'] ?? '') ?>",
  fuel: "<?= htmlspecialchars($f['fuel'] ?? '') ?>",
  body_type: "<?= htmlspecialchars($f['body_type'] ?? '') ?>",
  sort: "<?= htmlspecialchars($f['sort'] ?? 'longevity') ?>",
  view: "list",
  lat: "<?= htmlspecialchars($f['lat'] ?? '') ?>",
  lng: "<?= htmlspecialchars($f['lng'] ?? '') ?>",
  max_dist_km: "<?= htmlspecialchars($f['max_dist_km'] ?? '') ?>",
  qs() {
    const p = new URLSearchParams();
    if (this.min_longevity) p.set("min_longevity", this.min_longevity);
    if (this.max_price) p.set("max_price", this.max_price);
    if (this.make) p.set("make", this.make);
    if (this.transmission) p.set("transmission", this.transmission);
    if (this.fuel) p.set("fuel", this.fuel);
    if (this.body_type) p.set("body_type", this.body_type);
    if (this.sort) p.set("sort", this.sort);
    if (this.lat) p.set("lat", this.lat);
    if (this.lng) p.set("lng", this.lng);
    if (this.max_dist_km) p.set("max_dist_km", this.max_dist_km);
    return p.toString();
  }
}'>
  <div class="feed-filters">
    <!-- Geolocation -->
    <div>
      <label>Location</label>
      <button type="button" class="text-xs geo-btn" @click="
        if (navigator.geolocation) {
          navigator.geolocation.getCurrentPosition(pos => {
            lat = pos.coords.latitude;
            lng = pos.coords.longitude;
            max_dist_km = max_dist_km || 25;
          });
        }
      " x-text="lat && lng ? '📍 located' : '📍 use my location'">
      </button>
      <template x-if="lat && lng">
        <span class="text-tertiary text-xs" style="display:block;margin-top:4px">
          <span x-text="max_dist_km ? 'within ' + max_dist_km + ' km' : 'any distance'"></span>
          · <a href="#" @click.prevent="lat='';lng='';max_dist_km=''" style="color:var(--text-tertiary)">clear</a>
        </span>
      </template>
    </div>
    <template x-if="lat && lng">
      <div>
        <label>Max distance</label>
        <select x-model="max_dist_km" style="width:110px">
          <option value="">any</option>
          <option value="5">5 km</option>
          <option value="10">10 km</option>
          <option value="25">25 km</option>
          <option value="50">50 km</option>
          <option value="100">100 km</option>
        </select>
      </div>
    </template>
    <div>
      <label>Min longevity</label>
      <input type="range" min="<?= $facets['min_longevity'] ?>" max="<?= $facets['max_longevity'] ?>" x-model="min_longevity">
      <span class="text-tertiary text-xs" x-text="min_longevity ? min_longevity + '+' : 'any'"></span>
    </div>
    <div>
      <label>Max price (Kč)</label>
      <input type="number" placeholder="any" min="0" step="10000" x-model="max_price" style="width:120px">
    </div>
    <div>
      <label>Make</label>
      <select x-model="make">
        <option value="">any</option>
        <?php foreach ($facets['makes'] as $m): ?>
          <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Transmission</label>
      <select x-model="transmission">
        <option value="">any</option>
        <?php foreach ($facets['transmissions'] as $t): ?>
          <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Fuel</label>
      <select x-model="fuel">
        <option value="">any</option>
        <?php foreach ($facets['fuels'] as $fl): ?>
          <option value="<?= htmlspecialchars($fl) ?>"><?= htmlspecialchars($fl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if (!empty($facets['body_types'])): ?>
    <div>
      <label>Body</label>
      <select x-model="body_type">
        <option value="">any</option>
        <?php foreach ($facets['body_types'] as $bt): ?>
          <option value="<?= htmlspecialchars($bt) ?>"><?= htmlspecialchars($bt) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <div>
      <label>Sort</label>
      <select x-model="sort">
        <option value="longevity">longevity</option>
        <option value="distance" x-show="lat && lng">nearest</option>
        <option value="price_asc">price ↑</option>
        <option value="price_desc">price ↓</option>
        <option value="value">best value</option>
        <option value="newest">newest</option>
      </select>
    </div>
    <div class="u-flex u-flex-between u-gap-2" style="align-items:flex-end">
      <button class="text-xs" @click="
        const p=new URLSearchParams(qs());
        htmx.ajax('GET','/api/cars?'+p.toString(),{target:'#results',swap:'innerHTML'});
      ">filter</button>
      <div class="u-flex u-gap-2">
        <button class="text-xs" :style="view==='list'?'font-weight:600':''" @click="view='list'">≡ list</button>
        <button class="text-xs" :style="view==='gallery'?'font-weight:600':''" @click="view='gallery'">⊞ gallery</button>
      </div>
    </div>
  </div>

  <div id="loading" class="htmx-indicator text-tertiary text-xs u-mb-3">Filtering…</div>

  <!-- Results -->
  <div id="results"
       hx-get="/api/cars?<?= htmlspecialchars(http_build_query(array_filter($f))) ?>"
       hx-trigger="load"
       hx-target="this">

    <!-- List view -->
    <div x-show="view==='list'" class="feed-list">
      <?php foreach ($cars as $c): ?>
        <?= feed_row($c) ?>
      <?php endforeach; ?>
    </div>

    <!-- Gallery view -->
    <div x-show="view==='gallery'" class="feed-grid">
      <?php foreach ($cars as $c): ?>
        <?= feed_card($c) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php
$content = ob_get_clean();
$title = 'Timeless — know the car you buy';
require __DIR__ . '/layout.php';

// ── helpers ──────────────────────────────────────────

function time_ago(string $dt): string
{
    if ($dt === 'now') return 'just now';
    $diff = time() - strtotime($dt);
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return floor($diff / 86400) . 'd ago';
}

function market_badge(?array $m): string
{
    if (!$m) return '';
    $pct = $m['price_vs_market_pct'];
    $cls = $pct > 5 ? 'badge--above' : ($pct < -5 ? 'badge--below' : 'badge--market');
    $label = $pct > 5 ? '+' . $pct . '%' : ($pct < -5 ? $pct . '%' : 'market');
    return '<span class="badge ' . $cls . '">' . $label . '</span>';
}

function next_urgency(array $car): string
{
    $current = $car['mileage_km'];
    $due = null;
    foreach ($car['common_failures'] as $f) {
        if ($f['trigger_km'] > $current) { $due = $f; break; }
    }
    if (!$due) return '';
    $kmLeft = $due['trigger_km'] - $current;
    if ($kmLeft < 5000) {
        return '<span class="tag tag--danger">⚠ ' . htmlspecialchars($due['part']) . ' @ ' . number_format($due['trigger_km']) . ' km</span>';
    }
    if ($kmLeft < 15000) {
        return '<span class="tag tag--warning">⚠ ' . htmlspecialchars($due['part']) . ' @ ' . number_format($due['trigger_km']) . ' km</span>';
    }
    return '<span class="tag">⚠ ' . htmlspecialchars($due['part']) . ' @ ' . number_format($due['trigger_km']) . ' km</span>';
}

function feed_row(array $c): string
{
    $scoreCol = score_color($c['longevity_score']);
    $market = market_badge($c['market']);
    $urgency = next_urgency($c);
    $trivial = ($c['timeless'] ?? false) ? '<span class="tag tag--timeless">TIMELESS</span>' : '';
    $dist = isset($c['_distance_km']) ? '<span class="tag">📍 ' . $c['_distance_km'] . ' km</span>' : '';
    return '
    <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="feed-row surface--hover" style="display:grid;text-decoration:none;color:inherit">
      <div class="feed-row__main">
        <div class="u-flex u-flex-between">
          <span class="feed-row__title">' . (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']) . '</span>
          ' . $trivial . '
        </div>
        <div class="feed-row__meta u-mt-1">' . htmlspecialchars($c['trim'] ?? '') . ' · ' . number_format($c['mileage_km']) . ' km · ' . $c['transmission'] . ' · ' . $c['fuel'] . '</div>
        <div class="u-mt-2">' . $urgency . $dist . '</div>
      </div>
      <div class="u-flex u-gap-3" style="align-items:center">
        ' . $market . '
        <span class="text-sm text-tertiary">' . ($c['market']['total_listings'] ?? 0) . ' listed</span>
      </div>
      <div class="feed-row__stats">
        <div class="feed-row__price">' . number_format($c['price_czk']) . ' Kč</div>
        <div>longevity <span style="color:' . $scoreCol . ';font-weight:600">' . $c['longevity_score'] . '</span></div>
        <div class="text-tertiary">' . number_format($c['avg_annual_repair_czk']) . ' Kč/yr</div>
      </div>
    </a>';
}

function feed_card(array $c): string
{
    $scoreCol = score_color($c['longevity_score']);
    $img = $c['image_url'] ?? null;
    $initials = htmlspecialchars(mb_substr($c['make'],0,1) . mb_substr(explode(' ',$c['model'])[0] ?? '',0,1));
    $imgDiv = $img
        ? '<img src="' . htmlspecialchars($img) . '" alt="" loading="lazy">'
        : '<div class="feed-card__image">' . $initials . '</div>';
    $trivial = ($c['timeless'] ?? false) ? '<span class="tag tag--timeless">TIMELESS</span>' : '';
    return '
    <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '" class="feed-card surface--hover" style="text-decoration:none;color:inherit">
      ' . $imgDiv . '
      <div class="feed-card__body">
        <div class="u-flex u-flex-between u-mb-2">
          <span class="feed-card__title">' . (int)$c['year'] . ' ' . htmlspecialchars($c['make'] . ' ' . $c['model']) . '</span>
          ' . $trivial . '
        </div>
        <div class="feed-card__meta">' . number_format($c['mileage_km']) . ' km · ' . $c['transmission'] . ' · ' . $c['fuel'] . '</div>
        <div class="feed-card__footer">
          <span class="u-text-mono" style="font-size:var(--font-size-lg);font-weight:500">' . number_format($c['price_czk']) . ' Kč</span>
          <span class="u-text-mono" style="color:' . $scoreCol . ';font-weight:600">' . $c['longevity_score'] . '</span>
        </div>
      </div>
    </a>';
}
