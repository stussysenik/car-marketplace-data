<?php
/**
 * Timeless — Prague auto intelligence.
 * Real <form method="GET"> + real <a> links. No SPA shell: every filter,
 * preset, sort and view is a crawlable, back-buttonable URL.
 */
ob_start();

$view = $_GET['view'] ?? 'magazine';
$preset = $f['preset'] ?? '';
$sort = $_GET['sort'] ?? 'deal';
$q = $f['q'] ?? ($f['search'] ?? '');

// Build a query string that preserves current filters, then override some.
$filter_params = [
  'q' => $f['q'] ?? '', 'search' => $f['search'] ?? '',
  'make' => $f['make'] ?? '', 'body_type' => $f['body_type'] ?? '',
  'transmission' => $f['transmission'] ?? '', 'fuel' => $f['fuel'] ?? '',
  'min_longevity' => $f['min_longevity'] ?? '', 'max_price' => $f['max_price'] ?? '',
  'max_mileage' => $f['max_mileage'] ?? '', 'sort' => $sort,
  'preset' => $preset, 'view' => $view,
];
$filter_params = array_filter($filter_params, fn($v) => $v !== '' && $v !== null);
$qs = function (array $overrides = []) use ($filter_params) {
    $p = array_merge($filter_params, $overrides);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($p);
};

$presets = [
  '' => ['label' => 'All', 'icon' => '✨'],
  'snipe' => ['label' => 'Deal Snipes', 'icon' => '🔥'],
  'bulletproof' => ['label' => 'Bulletproof', 'icon' => '🛡️'],
  'fewest_parts' => ['label' => 'Fewest Parts', 'icon' => '⚙️'],
  'naturally_aspirated' => ['label' => 'NA Only', 'icon' => '💨'],
  'timing_chain' => ['label' => 'Timing Chain', 'icon' => '⛓️'],
  'frugal' => ['label' => 'Sub-10k/yr', 'icon' => '💰'],
  'low_mileage' => ['label' => 'Low Mileage', 'icon' => '⚡'],
  'suv' => ['label' => 'Reliable SUVs', 'icon' => '🚙'],
  'timeless' => ['label' => 'Timeless', 'icon' => '👑'],
  'saved' => ['label' => 'Saved Picks', 'icon' => '★'],
];

$sorts = [
  'deal' => 'deal index', 'value' => 'best value', 'longevity' => 'longevity',
  'price_asc' => 'price ↑', 'price_desc' => 'price ↓', 'repair' => 'low upkeep',
  'mileage_asc' => 'low km', 'year' => 'newest',
];

$resultCount = count($cars);
?>

<header class="list-header">
  <div class="list-header__bar">
    <h1>timeless</h1>
    <div class="list-header__meta">
      <span class="u-text-mono"><?= number_format($resultCount) ?></span> listings
      <span class="text-tertiary">· Prague &amp; CZ</span>
    </div>
  </div>

  <!-- Search emitter + view toggle.
       The combobox is the monetized surface: every pick emits a real ?q= URL.
       data-hints is the billboard inventory — owned DOM slots the user can claim. -->
  <form method="GET" action="/" class="list-search" data-search-combobox="search"
        data-hints='<?= htmlspecialchars(json_encode($search_hints, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>'>
    <input type="hidden" name="preset" value="<?= htmlspecialchars($preset) ?>">
    <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
    <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
    <label for="search-input" class="list-search__label">Search</label>
    <div data-part="control">
      <input data-part="input" id="search-input" class="list-search__input"
             value="<?= htmlspecialchars($q) ?>"
             placeholder="search make, model, engine code… or pick a billboard ▾"
             autocomplete="off" spellcheck="false" role="combobox"
             aria-label="Search cars" aria-autocomplete="list" aria-expanded="false">
      <button type="button" data-part="trigger" class="list-search__trigger" aria-label="Show suggestions">▾</button>
    </div>
    <div data-part="positioner" class="list-search__positioner" hidden>
      <ul data-part="content" class="list-search__content" role="listbox" aria-label="Suggestions"></ul>
    </div>
    <div class="list-search__views" role="group" aria-label="View">
      <a href="<?= $qs(['view' => 'list']) ?>" class="view-pill <?= $view === 'list' ? 'view-pill--active' : '' ?>">list</a>
      <a href="<?= $qs(['view' => 'gallery']) ?>" class="view-pill <?= $view === 'gallery' ? 'view-pill--active' : '' ?>">cards</a>
      <a href="<?= $qs(['view' => 'reader']) ?>" class="view-pill <?= $view === 'reader' ? 'view-pill--active' : '' ?>">table</a>
      <a href="<?= $qs(['view' => 'magazine']) ?>" class="view-pill <?= $view === 'magazine' ? 'view-pill--active' : '' ?>" title="3D magazine browse">magazine</a>
    </div>
  </form>

  <!-- Preset category links -->
  <nav class="presets" aria-label="Criteria">
    <?php foreach ($presets as $key => $p): ?>
      <?php if ($key === 'saved'): ?>
        <a href="<?= $qs(['preset' => 'saved']) ?>" class="preset-link <?= $preset === 'saved' ? 'preset-link--active' : '' ?>" data-saved-link><?= $p['icon'] ?> <?= $p['label'] ?></a>
      <?php else: ?>
        <a href="<?= $qs(['preset' => $key]) ?>" class="preset-link <?= $preset === $key ? 'preset-link--active' : '' ?>"><?= $p['icon'] ?> <?= $p['label'] ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>

  <!-- Faceted filters -->
  <form method="GET" action="/" class="list-filters">
    <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
    <input type="hidden" name="preset" value="<?= htmlspecialchars($preset) ?>">
    <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">

    <label class="filter">
      <span class="filter__label">make</span>
      <select name="make" onchange="this.form.submit()">
        <option value="">all</option>
        <?php foreach ($facets['makes'] as $m): ?>
          <option value="<?= htmlspecialchars($m) ?>" <?= ($f['make'] ?? '') === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="filter">
      <span class="filter__label">body</span>
      <select name="body_type" onchange="this.form.submit()">
        <option value="">all</option>
        <?php foreach ($facets['body_types'] as $bt): ?>
          <option value="<?= htmlspecialchars($bt) ?>" <?= ($f['body_type'] ?? '') === $bt ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($bt)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="filter">
      <span class="filter__label">trans</span>
      <select name="transmission" onchange="this.form.submit()">
        <option value="">all</option>
        <?php foreach ($facets['transmissions'] as $t): ?>
          <option value="<?= htmlspecialchars($t) ?>" <?= ($f['transmission'] ?? '') === $t ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($t)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="filter">
      <span class="filter__label">fuel</span>
      <select name="fuel" onchange="this.form.submit()">
        <option value="">all</option>
        <?php foreach ($facets['fuels'] as $fl): ?>
          <option value="<?= htmlspecialchars($fl) ?>" <?= ($f['fuel'] ?? '') === $fl ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($fl)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="filter">
      <span class="filter__label">max price</span>
      <input type="number" name="max_price" value="<?= htmlspecialchars($f['max_price'] ?? '') ?>" min="0" step="25000" placeholder="any" onchange="this.form.submit()">
    </label>

    <label class="filter">
      <span class="filter__label">max km</span>
      <input type="number" name="max_mileage" value="<?= htmlspecialchars($f['max_mileage'] ?? '') ?>" min="0" step="20000" placeholder="any" onchange="this.form.submit()">
    </label>

    <label class="filter">
      <span class="filter__label">sort</span>
      <select name="sort" onchange="this.form.submit()">
        <?php foreach ($sorts as $k => $lbl): ?>
          <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <a href="/" class="filter-reset">reset</a>
  </form>
</header>

<main class="list-main">
  <?= render_feed_results($cars, $show_hero, $view) ?>
</main>

<?php $fresh = feed_freshness(); if ($fresh['total_cars'] > 0): ?>
<div class="feed-freshness u-mt-5 text-tertiary text-xs">
  <span>Verified <?= htmlspecialchars(time_ago($fresh['newest_at'])) ?></span>
  <span style="margin:0 var(--space-2)">·</span>
  <span class="u-text-mono"><?= number_format($fresh['total_cars']) ?> open-data vehicles indexed</span>
  <span style="margin:0 var(--space-2)">·</span>
  <span class="u-text-mono"><?= number_format($fresh['available_now']) ?> active listings in Prague &amp; CZ</span>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$title = ($q ? htmlspecialchars($q) . ' — ' : '') . 'Timeless — Prague auto intelligence';
require __DIR__ . '/layout.php';
