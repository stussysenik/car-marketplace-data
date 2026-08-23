<?php
/**
 * Timeless — Scandinavian Automotive Intelligence & Marketplace
 * Features:
 *  - Unified Single 1D Feed Component with Snap-to-Grid Deal Carousel
 *  - Architectural Primitive Presets (Fewest Moving Parts, NA Only, Timing Chain, Bulletproof, Snipe)
 *  - Persisted Saved Picks Engine (Client-side localStorage + Filter)
 *  - Reader's Mode / Dieter Rams High-Density Comparison Matrix
 *  - Instant Faceted Search with htmx & Alpine.js
 */
ob_start();
$leadCar = $cars[0] ?? null;
?>

<section class="hero">
  <div class="u-flex u-flex-between u-flex-wrap u-gap-3" style="align-items:flex-end">
    <div>
      <!-- <div class="u-flex u-gap-2 u-mb-2" style="align-items:center">
        <span class="tag tag--timeless">BUYER INTELLIGENCE FOR REAL PEOPLE</span>
        <span class="text-xs text-tertiary">208 curated dossiers · Prague & Czech market</span>
      </div> -->
      <!-- <h1>Know the cost before you commit.</h1> -->
      <!-- <p class="lead">Timeless turns a confusing used-car listing into a clear decision: what will wear out, what it may cost, and whether the asking price makes sense through <strong>200,000 km</strong>.</p> -->
      <!-- <div class="u-flex u-flex-wrap u-gap-2 u-mt-4" style="align-items:center">
        <?php if ($leadCar): ?>
          <a class="btn-apply" href="<?= site_url('/car.php?id=' . urlencode($leadCar['id'])) ?>">See a decision-ready car →</a>
        <?php endif; ?>
        <a class="btn-secondary" href="/methodology">See how the model works</a>
      </div> -->
    </div>
  </div>
  <!-- <div class="hero-proof u-mt-5" aria-label="What every listing includes">
    <div><strong class="u-text-mono">200k</strong><span>km ownership horizon</span></div>
    <div><strong class="u-text-mono">4</strong><span>decision signals per car</span></div>
    <div><strong class="u-text-mono">299 Kč</strong><span>one-time full report</span></div>
  </div> -->
</section>

<!-- Unified Feed Container: state transitions live in assets/app.js. -->
<div x-data='timelessState(<?= json_encode([
  'preset' => $f['preset'] ?? '',
  'q' => $f['q'] ?? $f['search'] ?? '',
  'min_longevity' => $f['min_longevity'] ?? '',
  'max_price' => $f['max_price'] ?? '',
  'max_mileage' => $f['max_mileage'] ?? '',
  'make' => $f['make'] ?? '',
  'transmission' => $f['transmission'] ?? '',
  'fuel' => $f['fuel'] ?? '',
  'body_type' => $f['body_type'] ?? '',
  'sort' => $_GET['sort'] ?? 'deal',
  'lat' => $f['lat'] ?? '',
  'lng' => $f['lng'] ?? '',
  'max_dist_km' => $f['max_dist_km'] ?? '',
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>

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
        <input type="search" data-feed-search placeholder="e.g. 2GR-FE, K24, Lexus, wagon, manual..." x-model="q" @input.debounce.300ms="apply()" style="width:100%" aria-label="Search make, model, or engine code">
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
        <button type="button" class="geo-btn" @click="locate()" x-text="lat && lng ? '📍 Located' : '📍 Near Me'">
        </button>
      </div>

      <!-- Action buttons & View switcher -->
      <div class="u-flex u-gap-2" style="align-items:flex-end;margin-left:auto">
        <button class="btn-apply" type="button" @click="resetFilters()" style="background:transparent;color:var(--text-secondary);border:1px solid var(--border)" title="Reset all filters">
          reset
        </button>

        <!-- 3-Mode View Switcher (Gallery, List, Reader Matrix) -->
        <div class="view-toggle">
          <button type="button" data-view="gallery" :class="view==='gallery' ? 'view-toggle__btn view-toggle__btn--active' : 'view-toggle__btn'" @click="setView('gallery')" title="Visual Gallery Cards (G)">🔲 Cards</button>
          <button type="button" data-view="list" :class="view==='list' ? 'view-toggle__btn view-toggle__btn--active' : 'view-toggle__btn'" @click="setView('list')" title="Compact Rows (L)">📋 Rows</button>
          <button type="button" data-view="reader" :class="view==='reader' ? 'view-toggle__btn view-toggle__btn--active' : 'view-toggle__btn'" @click="setView('reader')" title="Reader's Mode Matrix (R)">📖 Reader</button>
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
