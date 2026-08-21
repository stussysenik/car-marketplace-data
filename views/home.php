<?php
/**
 * Home: live filterable feed. List view + gallery view toggle (Alpine).
 * Market context on every row. Scrape freshness in footer.
 */
ob_start();
?>

<section class="hero">
  <h1>Buy the car, not the repair bill.</h1>
  <p class="lead">Every car ranked by what it costs to keep alive to <strong>200,000 km</strong> — common failures, repair costs, longevity. Prague. Updated <?= time_ago($cars[0]['scraped_at'] ?? 'now') ?>.</p>
</section>

<!-- Filters + view toggle -->
<div x-data='{
  min_longevity: "<?= htmlspecialchars($f['min_longevity'] ?? '') ?>",
  max_price: "<?= htmlspecialchars($f['max_price'] ?? '') ?>",
  make: "<?= htmlspecialchars($f['make'] ?? '') ?>",
  transmission: "<?= htmlspecialchars($f['transmission'] ?? '') ?>",
  fuel: "<?= htmlspecialchars($f['fuel'] ?? '') ?>",
  body_type: "<?= htmlspecialchars($f['body_type'] ?? '') ?>",
  sort: "<?= htmlspecialchars($_GET['sort'] ?? 'longevity') ?>",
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
  },
  apply() {
    htmx.ajax("GET", "/?" + this.qs(), {target: "#results", swap: "innerHTML", indicator: "#loading"});
  }
}'>
  <div class="feed-filters">
    <div class="feed-filters__row">
      <!-- Geolocation -->
      <div>
        <label>Location</label>
        <button type="button" class="geo-btn" @click="
          if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(pos => {
              lat = pos.coords.latitude;
              lng = pos.coords.longitude;
              max_dist_km = max_dist_km || 25;
              sort = 'distance';
              apply();
            });
          }
        " x-text="lat && lng ? '📍 located' : '📍 use my location'">
        </button>
        <template x-if="lat && lng">
          <span class="text-tertiary text-xs" style="display:block;margin-top:4px">
            <span x-text="max_dist_km ? 'within ' + max_dist_km + ' km' : 'any distance'"></span>
            · <a href="#" @click.prevent="lat='';lng='';max_dist_km='';sort='longevity';apply()" style="color:var(--text-tertiary)">clear</a>
          </span>
        </template>
      </div>
      <template x-if="lat && lng">
        <div>
          <label>Max distance</label>
          <select x-model="max_dist_km" @change="apply()" style="width:110px">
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
        <label>Make</label>
        <select x-model="make" @change="apply()">
          <option value="">any</option>
          <?php foreach ($facets['makes'] as $m): ?>
            <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Transmission</label>
        <select x-model="transmission" @change="apply()">
          <option value="">any</option>
          <?php foreach ($facets['transmissions'] as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Fuel</label>
        <select x-model="fuel" @change="apply()">
          <option value="">any</option>
          <?php foreach ($facets['fuels'] as $fl): ?>
            <option value="<?= htmlspecialchars($fl) ?>"><?= htmlspecialchars($fl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="feed-filters__row">
      <div>
        <label>Min longevity: <span class="u-text-mono" style="color:var(--text);font-weight:600" x-text="min_longevity || 'any'"></span></label>
        <input type="range" min="<?= $facets['min_longevity'] ?>" max="<?= $facets['max_longevity'] ?>" x-model="min_longevity" @input.debounce.250ms="apply()" style="width:100%">
      </div>
      <div>
        <label>Max price (Kč)</label>
        <input type="number" placeholder="any" min="0" step="10000" x-model="max_price" @input.debounce.300ms="apply()" style="width:120px">
      </div>
      <div>
        <label>Sort</label>
        <select x-model="sort" @change="apply()">
          <option value="longevity">longevity</option>
          <option value="distance" x-show="lat && lng">nearest</option>
          <option value="price_asc">price ↑</option>
          <option value="price_desc">price ↓</option>
          <option value="value">best value</option>
          <option value="newest">newest</option>
        </select>
      </div>
      <div class="u-flex u-gap-2" style="align-items:flex-end">
        <button class="btn-apply" type="button" @click="apply()">apply filters</button>
        <div class="view-toggle">
          <button type="button" :class="view==='list' ? 'view-toggle__btn view-toggle__btn--active' : 'view-toggle__btn'" @click="view='list'" aria-label="List view">≡</button>
          <button type="button" :class="view==='gallery' ? 'view-toggle__btn view-toggle__btn--active' : 'view-toggle__btn'" @click="view='gallery'" aria-label="Gallery view">⊞</button>
        </div>
      </div>
    </div>
  </div>

  <div id="loading" class="htmx-indicator text-tertiary text-xs u-mb-3">Filtering…</div>

  <!-- Results -->
  <div id="results">
    <?= render_feed_results($cars) ?>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Timeless — know the car you buy';
require __DIR__ . '/layout.php';
