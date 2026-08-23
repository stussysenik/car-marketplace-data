<?php
/**
 * Timeless — Scandinavian Automotive Intelligence & Marketplace
 * Features:
 *  - Unified Single 1D Feed Component with Snap-to-Grid Deal Carousel
 *  - Architectural Primitive Presets (Fewest Moving Parts, NA Only, Timing Chain, Bulletproof, Snipe)
 *  - Persisted Saved Picks Engine (Client-side localStorage + Filter)
 *  - Reader's Mode / Dieter Rams High-Density Comparison Matrix
 *  - Real-time Faceted Search with htmx & Alpine.js
 */
ob_start();
?>

<section class="hero">
  <div class="u-flex u-flex-between u-flex-wrap u-gap-3" style="align-items:flex-end">
    <div>
      <div class="u-flex u-gap-2 u-mb-2" style="align-items:center">
        <span class="tag tag--timeless">SCANDINAVIAN AUTOMOTIVE INTELLIGENCE</span>
        <span class="text-xs text-tertiary">208 verified open-data dossiers · Prague & Regional Czech Market</span>
      </div>
      <h1>Buy the car, not the repair bill.</h1>
      <p class="lead">Every vehicle ranked deterministically by mechanical simplicity, component wear triggers, real-world catalog repair pricing, and <strong>200,000 km total cost of ownership</strong>.</p>
    </div>
  </div>
</section>

<!-- Unified Feed Container with Alpine.js & htmx -->
<div x-data='{
  preset: "<?= htmlspecialchars($f['preset'] ?? '') ?>",
  q: "<?= htmlspecialchars($f['q'] ?? $f['search'] ?? '') ?>",
  min_longevity: "<?= htmlspecialchars($f['min_longevity'] ?? '') ?>",
  max_price: "<?= htmlspecialchars($f['max_price'] ?? '') ?>",
  max_mileage: "<?= htmlspecialchars($f['max_mileage'] ?? '') ?>",
  make: "<?= htmlspecialchars($f['make'] ?? '') ?>",
  transmission: "<?= htmlspecialchars($f['transmission'] ?? '') ?>",
  fuel: "<?= htmlspecialchars($f['fuel'] ?? '') ?>",
  body_type: "<?= htmlspecialchars($f['body_type'] ?? '') ?>",
  sort: "<?= htmlspecialchars($_GET['sort'] ?? 'deal') ?>",
  view: localStorage.getItem("timeless_view") || "gallery",
  saved_picks: JSON.parse(localStorage.getItem("timeless_saved_picks") || "[]"),
  lat: "<?= htmlspecialchars($f['lat'] ?? '') ?>",
  lng: "<?= htmlspecialchars($f['lng'] ?? '') ?>",
  max_dist_km: "<?= htmlspecialchars($f['max_dist_km'] ?? '') ?>",

  setView(v) {
    this.view = v;
    localStorage.setItem("timeless_view", v);
  },

  isSaved(id) {
    return this.saved_picks.includes(id);
  },

  toggleSave(id) {
    if (this.isSaved(id)) {
      this.saved_picks = this.saved_picks.filter(x => x !== id);
    } else {
      this.saved_picks.push(id);
    }
    localStorage.setItem("timeless_saved_picks", JSON.stringify(this.saved_picks));
    if (this.preset === "saved") {
      this.apply();
    }
  },

  setPreset(p) {
    this.preset = (this.preset === p) ? "" : p;
    this.apply();
  },

  qs() {
    const p = new URLSearchParams();
    if (this.preset) p.set("preset", this.preset);
    if (this.preset === "saved" && this.saved_picks.length > 0) {
      p.set("saved_ids", this.saved_picks.join(","));
    }
    if (this.q) p.set("q", this.q);
    if (this.min_longevity) p.set("min_longevity", this.min_longevity);
    if (this.max_price) p.set("max_price", this.max_price);
    if (this.max_mileage) p.set("max_mileage", this.max_mileage);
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
  },

  resetFilters() {
    this.preset = "";
    this.q = "";
    this.min_longevity = "";
    this.max_price = "";
    this.max_mileage = "";
    this.make = "";
    this.transmission = "";
    this.fuel = "";
    this.body_type = "";
    this.sort = "deal";
    this.lat = "";
    this.lng = "";
    this.max_dist_km = "";
    this.apply();
  }
}'>

  <!-- Architectural Criteria & Saved Picks Presets Bar -->
  <div class="presets-bar u-mb-4">
    <div class="presets-label">CRITERIA:</div>
    <div class="presets-scroll">
      <button type="button" class="preset-chip" :class="preset === '' ? 'preset-chip--active' : ''" @click="setPreset('')">
        ✨ All 208 Vehicles
      </button>

      <button type="button" class="preset-chip preset-chip--saved" :class="preset === 'saved' ? 'preset-chip--active' : ''" @click="setPreset('saved')">
        ★ Saved Picks (<span x-text="saved_picks.length"></span>)
      </button>

      <button type="button" class="preset-chip" :class="preset === 'fewest_parts' ? 'preset-chip--active' : ''" @click="setPreset('fewest_parts')">
        ⚙️ Fewest Moving Parts (NA + Chain)
      </button>

      <button type="button" class="preset-chip" :class="preset === 'naturally_aspirated' ? 'preset-chip--active' : ''" @click="setPreset('naturally_aspirated')">
        💨 Naturally Aspirated Only
      </button>

      <button type="button" class="preset-chip" :class="preset === 'timing_chain' ? 'preset-chip--active' : ''" @click="setPreset('timing_chain')">
        ⛓️ Timing Chain (Zero Belt Upkeep)
      </button>

      <button type="button" class="preset-chip" :class="preset === 'snipe' ? 'preset-chip--active' : ''" @click="setPreset('snipe')">
        🔥 Deal Snipes (Under Market)
      </button>

      <button type="button" class="preset-chip" :class="preset === 'bulletproof' ? 'preset-chip--active' : ''" @click="setPreset('bulletproof')">
        🛡️ Bulletproof (88+ Longevity)
      </button>

      <button type="button" class="preset-chip" :class="preset === 'frugal' ? 'preset-chip--active' : ''" @click="setPreset('frugal')">
        💰 Sub-10k Kč/yr Upkeep
      </button>

      <button type="button" class="preset-chip" :class="preset === 'low_mileage' ? 'preset-chip--active' : ''" @click="setPreset('low_mileage')">
        ⚡ Low Mileage (&lt; 110k km)
      </button>

      <button type="button" class="preset-chip" :class="preset === 'suv' ? 'preset-chip--active' : ''" @click="setPreset('suv')">
        🚙 Reliable SUVs
      </button>

      <button type="button" class="preset-chip" :class="preset === 'timeless' ? 'preset-chip--active' : ''" @click="setPreset('timeless')">
        👑 Timeless Classics
      </button>
    </div>
  </div>

  <!-- Faceted Filter Controls (Scandinavian Strict Grid) -->
  <div class="feed-filters surface u-mb-4" style="padding:var(--space-4);border:1px solid var(--border)">
    <!-- Row 1: Search Query + Faceted Selectors -->
    <div class="feed-filters__row u-mb-3">
      <div style="flex:2.2;min-width:220px">
        <label>Search Make / Model / Engine Code</label>
        <input type="text" placeholder="e.g. 2GR-FE, K24, Lexus, wagon, manual..." x-model="q" @input.debounce.300ms="apply()" style="width:100%">
      </div>

      <div style="flex:1;min-width:120px">
        <label>Make</label>
        <select x-model="make" @change="apply()" style="width:100%">
          <option value="">all makes</option>
          <?php foreach ($facets['makes'] as $m): ?>
            <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="flex:1;min-width:120px">
        <label>Body Architecture</label>
        <select x-model="body_type" @change="apply()" style="width:100%">
          <option value="">all bodies</option>
          <?php foreach ($facets['body_types'] as $bt): ?>
            <option value="<?= htmlspecialchars($bt) ?>"><?= htmlspecialchars(ucfirst($bt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="flex:1;min-width:120px">
        <label>Transmission</label>
        <select x-model="transmission" @change="apply()" style="width:100%">
          <option value="">all gearboxes</option>
          <?php foreach ($facets['transmissions'] as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars(ucfirst($t)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="flex:1;min-width:120px">
        <label>Fuel</label>
        <select x-model="fuel" @change="apply()" style="width:100%">
          <option value="">all fuels</option>
          <?php foreach ($facets['fuels'] as $fl): ?>
            <option value="<?= htmlspecialchars($fl) ?>"><?= htmlspecialchars(ucfirst($fl)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Row 2: Sliders, Sorters & View Switcher -->
    <div class="feed-filters__row" style="align-items:flex-end">
      <div style="flex:1.2;min-width:160px">
        <label>Min Longevity: <span class="u-text-mono" style="color:var(--text);font-weight:600" x-text="min_longevity || 'any'"></span></label>
        <input type="range" min="<?= $facets['min_longevity'] ?>" max="<?= $facets['max_longevity'] ?>" x-model="min_longevity" @input.debounce.200ms="apply()">
      </div>

      <div style="flex:1;min-width:120px">
        <label>Max Price (Kč)</label>
        <input type="number" placeholder="any" min="0" step="25000" x-model="max_price" @input.debounce.300ms="apply()" style="width:100%">
      </div>

      <div style="flex:1;min-width:120px">
        <label>Max Mileage (km)</label>
        <input type="number" placeholder="any" min="0" step="20000" x-model="max_mileage" @input.debounce.300ms="apply()" style="width:100%">
      </div>

      <div style="flex:1.2;min-width:160px">
        <label>Sort Feed</label>
        <select x-model="sort" @change="apply()" style="width:100%">
          <option value="deal">🔥 Deal Snipe Index</option>
          <option value="simplicity">⚙️ Fewest Moving Parts</option>
          <option value="value">💎 Best Value</option>
          <option value="longevity">⭐ Longevity Score</option>
          <option value="price_asc">💰 Lowest Price</option>
          <option value="price_desc">📈 Highest Price</option>
          <option value="repair">🔧 Lowest Annual Repairs</option>
          <option value="mileage_asc">🚗 Lowest Mileage</option>
          <option value="year">📅 Newest Year</option>
          <option value="distance" x-show="lat && lng">📍 Nearest to Me</option>
        </select>
      </div>

      <!-- Distance Geolocation button -->
      <div>
        <label>Proximity</label>
        <button type="button" class="geo-btn" @click="
          if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(pos => {
              lat = pos.coords.latitude;
              lng = pos.coords.longitude;
              max_dist_km = max_dist_km || 35;
              sort = 'distance';
              apply();
            });
          }
        " x-text="lat && lng ? '📍 Located' : '📍 Near Me'">
        </button>
      </div>

      <!-- Action buttons & View switcher -->
      <div class="u-flex u-gap-2" style="align-items:flex-end;margin-left:auto">
        <button class="btn-apply" type="button" @click="resetFilters()" style="background:transparent;color:var(--text-secondary);border:1px solid var(--border)" title="Reset all filters">
          reset
        </button>

        <!-- 3-Mode View Switcher (Gallery, List, Reader Matrix) -->
        <div class="view-toggle">
          <button type="button" :class="view==='gallery' ? 'view-toggle__btn view-toggle__btn--active' : 'view-toggle__btn'" @click="setView('gallery')" title="Visual Gallery Cards">🔲 Cards</button>
          <button type="button" :class="view==='list' ? 'view-toggle__btn view-toggle__btn--active' : 'view-toggle__btn'" @click="setView('list')" title="Compact Rows">📋 Rows</button>
          <button type="button" :class="view==='reader' ? 'view-toggle__btn view-toggle__btn--active' : 'view-toggle__btn'" @click="setView('reader')" title="Reader's Mode Matrix">📖 Reader</button>
        </div>
      </div>
    </div>
  </div>

  <div id="loading" class="htmx-indicator text-tertiary text-xs u-mb-3">
    <span>Recalculating 208 vehicle reliability matrices…</span>
  </div>

  <!-- Dynamic Results Container -->
  <div id="results">
    <?= render_feed_results($cars, $show_hero) ?>
  </div>

  <!-- Freshness & Availability Footer -->
  <?php $fresh = feed_freshness(); if ($fresh['total_cars'] > 0): ?>
  <div class="feed-freshness u-mt-5 text-tertiary text-xs">
    <span>Verified <?= htmlspecialchars(time_ago($fresh['newest_at'])) ?></span>
    <span style="margin:0 var(--space-2)">·</span>
    <span class="u-text-mono"><?= number_format($fresh['total_cars']) ?> open-data vehicles indexed</span>
    <span style="margin:0 var(--space-2)">·</span>
    <span class="u-text-mono"><?= number_format($fresh['available_now']) ?> active listings in Prague & CZ</span>
    <?php if ($fresh['today'] > 0): ?>
    <span style="margin:0 var(--space-2)">·</span>
    <span class="u-text-mono"><?= number_format($fresh['today']) ?> refreshed today</span>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$title = 'Timeless — Scandinavian Automotive Intelligence & Marketplace';
require __DIR__ . '/layout.php';
