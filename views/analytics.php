<?php ob_start(); ?>

<div class="section--tight">
  <h1>Market Analytics</h1>
  <p>Prague car market overview — prices, common failures, longevity by make.</p>
</div>

<div id="analytics-data"
     hx-get="/api/analytics"
     hx-trigger="load"
     hx-target="this"
     class="u-mt-5">

  <div class="text-tertiary text-xs htmx-indicator">Loading analytics…</div>

  <!-- Injected by htmx -->
  <div x-data="{ data: null }" x-init="
    document.body.addEventListener('htmx:afterSwap', (e) => {
      if (e.detail.target.id === 'analytics-data') {
        try { data = JSON.parse(e.detail.xhr.responseText); } catch(e) {}
      }
    });
  ">
    <!-- Overview stats -->
    <div x-show="data" class="surface u-mb-5" style="padding:var(--space-5)">
      <div class="detail-stats" style="border:none;margin:0">
        <div class="detail-stat">
          <div class="detail-stat__label">Total listings</div>
          <div class="detail-stat__value" x-text="data?.overview?.total_cars">—</div>
        </div>
        <div class="detail-stat">
          <div class="detail-stat__label">Avg price</div>
          <div class="detail-stat__value" x-text="data?.overview?.avg_price_czk ? (data.overview.avg_price_czk/1000).toFixed(0)+'k' : '—'">—</div>
        </div>
        <div class="detail-stat">
          <div class="detail-stat__label">Avg longevity</div>
          <div class="detail-stat__value" x-text="data?.overview?.avg_longevity">—</div>
        </div>
        <div class="detail-stat">
          <div class="detail-stat__label">Makes</div>
          <div class="detail-stat__value" x-text="data?.overview?.total_makes">—</div>
        </div>
        <div class="detail-stat">
          <div class="detail-stat__label">Last scrape</div>
          <div class="detail-stat__value" x-text="data?.overview?.last_scrape_at ? timeAgo(data.overview.last_scrape_at) : '—'">—</div>
        </div>
      </div>
    </div>

    <!-- Grid -->
    <div x-show="data" class="analytics-grid">
      <!-- Price by make -->
      <div class="analytics-card">
        <h3>Avg price by make</h3>
        <div class="bar-chart u-mt-3">
          <template x-for="row in (data?.price_by_make || [])" :key="row.make">
            <div class="bar-row">
              <div class="bar-row__label" x-text="row.make"></div>
              <div class="bar-row__track">
                <div class="bar-row__fill" :style="`width:${Math.min(100, (row.avg_price / (data?.price_by_make?.[0]?.avg_price || 1)) * 100)}%`"></div>
              </div>
              <div class="bar-row__value" x-text="(row.avg_price/1000).toFixed(0)+'k'"></div>
            </div>
          </template>
        </div>
      </div>

      <!-- Longevity by make -->
      <div class="analytics-card">
        <h3>Longevity by make</h3>
        <div class="bar-chart u-mt-3">
          <template x-for="row in (data?.longevity_by_make || [])" :key="row.make">
            <div class="bar-row">
              <div class="bar-row__label" x-text="row.make"></div>
              <div class="bar-row__track">
                <div class="bar-row__fill" :style="`width:${row.avg_longevity}%;background:${row.avg_longevity >= 85 ? 'var(--success)' : row.avg_longevity >= 70 ? 'var(--warning)' : 'var(--danger)'}`"></div>
              </div>
              <div class="bar-row__value" x-text="row.avg_longevity.toFixed(0)"></div>
            </div>
          </template>
        </div>
      </div>

      <!-- Common repairs -->
      <div class="analytics-card">
        <h3>Most common repairs</h3>
        <div class="bar-chart u-mt-3">
          <template x-for="row in (data?.common_repairs || [])" :key="row.part">
            <div class="bar-row">
              <div class="bar-row__label" x-text="row.part"></div>
              <div class="bar-row__track">
                <div class="bar-row__fill" :style="`width:${Math.min(100, (row.frequency / (data?.common_repairs?.[0]?.frequency || 1)) * 100)}%`"></div>
              </div>
              <div class="bar-row__value" x-text="row.frequency + '×'"></div>
            </div>
          </template>
        </div>
      </div>

      <!-- Best value -->
      <div class="analytics-card">
        <h3>Best value picks</h3>
        <div class="bar-chart u-mt-3">
          <template x-for="(row, i) in (data?.best_value || [])" :key="row.id">
            <a href="/car.php?id=" :href="'/car.php?id='+row.id" class="bar-row" style="text-decoration:none;color:inherit" :style="i === 0 ? 'font-weight:500' : ''">
              <div class="bar-row__label" x-text="(i+1)+'. '+row.make+' '+row.model"></div>
              <div class="bar-row__track">
                <div class="bar-row__fill" :style="`width:${Math.min(100, (row.value_score / (data?.best_value?.[0]?.value_score || 1)) * 100)}%;background:var(--success)`"></div>
              </div>
              <div class="bar-row__value" x-text="row.value_score.toFixed(1)"></div>
            </a>
          </template>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function timeAgo(iso) {
  var diff = Math.floor((Date.now() - new Date(iso).getTime()) / 60000);
  if (diff < 60) return diff + 'm ago';
  if (diff < 1440) return Math.floor(diff/60) + 'h ago';
  return Math.floor(diff/1440) + 'd ago';
}
</script>

<?php
$content = ob_get_clean();
$title = 'Market Analytics — Timeless';
require __DIR__ . '/layout.php';
