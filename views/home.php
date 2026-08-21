<?php
/**
 * Home: live filterable listing. Filters drive an htmx request to /api/cars;
 * Alpine holds filter state. Pure function of (cars, facets, filters).
 */
ob_start();
?>

<section class="mb5">
  <h1 class="f1 fw7 mb2">Buy the car, not the repair bill.</h1>
  <p class="f4 gray measure-wide">
    Every car here, ranked by what it actually costs to keep alive to
    <span class="near-white">200,000 km</span> — common failures, real repair
    costs, longevity. Prague.
  </p>
</section>

<!-- Filters: Alpine holds state, htmx posts to /api/cars, swaps #results -->
<form
  x-data='{
    min_longevity: "<?= htmlspecialchars($f['min_longevity'] ?? '') ?>",
    max_price: "<?= htmlspecialchars($f['max_price'] ?? '') ?>",
    make: "<?= htmlspecialchars($f['make'] ?? '') ?>",
    transmission: "<?= htmlspecialchars($f['transmission'] ?? '') ?>",
    fuel: "<?= htmlspecialchars($f['fuel'] ?? '') ?>",
    timeless: "<?= htmlspecialchars($f['timeless'] ?? '') ?>",
    qs() {
      const p = new URLSearchParams();
      if (this.min_longevity) p.set("min_longevity", this.min_longevity);
      if (this.max_price) p.set("max_price", this.max_price);
      if (this.make) p.set("make", this.make);
      if (this.transmission) p.set("transmission", this.transmission);
      if (this.fuel) p.set("fuel", this.fuel);
      if (this.timeless) p.set("timeless", this.timeless);
      return p.toString();
    }
  }'
  hx-get="/api/cars"
  hx-target="#results"
  hx-trigger="load, input from:find input, change from:find select delay:200ms"
  hx-include="this"
  hx-vals="js:{...Object.fromEntries(new URLSearchParams(qs()))}"
  hx-indicator="#loading"
  class="bg-white-05 br3 pa4 mb5"
>
  <div class="flex flex-wrap gap3 items-end">
    <div>
      <label class="db f6 gray mb1">Min longevity</label>
      <input type="range" min="<?= $facets['min_longevity'] ?>" max="<?= $facets['max_longevity'] ?>"
             x-model="min_longevity"
             class="input-reset w-100">
      <span class="f6 silver" x-text="min_longevity ? min_longevity + '+' : 'any'"></span>
    </div>

    <div>
      <label class="db f6 gray mb1">Max price (Kč)</label>
      <input type="number" placeholder="any" min="0" step="10000"
             x-model="max_price" class="input-reset ba b--dark-gray bg-near-black near-white pa2 br2 w4">
    </div>

    <div>
      <label class="db f6 gray mb1">Make</label>
      <select x-model="make" class="input-reset ba b--dark-gray bg-near-black near-white pa2 br2">
        <option value="">any</option>
        <?php foreach ($facets['makes'] as $m): ?>
          <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="db f6 gray mb1">Transmission</label>
      <select x-model="transmission" class="input-reset ba b--dark-gray bg-near-black near-white pa2 br2">
        <option value="">any</option>
        <?php foreach ($facets['transmissions'] as $t): ?>
          <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="db f6 gray mb1">Fuel</label>
      <select x-model="fuel" class="input-reset ba b--dark-gray bg-near-black near-white pa2 br2">
        <option value="">any</option>
        <?php foreach ($facets['fuels'] as $fl): ?>
          <option value="<?= htmlspecialchars($fl) ?>"><?= htmlspecialchars($fl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="flex items-center gap2">
      <input type="checkbox" id="timeless" value="1" x-model="timeless"
             class="input-reset">
      <label for="timeless" class="f6 silver pointer">Timeless only</label>
    </div>
  </div>
</form>

<div id="loading" class="htmx-indicator gray f6 mb3">Filtering…</div>

<!-- Result cards: rendered server-side, swapped by htmx -->
<div id="results"
     hx-get="/api/cars?<?= htmlspecialchars(http_build_query(array_filter($f))) ?>"
     hx-trigger="load"
     hx-target="this"
     class="flex flex-wrap gap3">
  <?php foreach ($cars as $c): ?>
    <?= card($c) ?>
  <?php endforeach; ?>
</div>

<?php
$content = ob_get_clean();
$title = 'Timeless — know the car you buy';
require __DIR__ . '/layout.php';

function card(array $c): string
{
    $score = $c['longevity_score'];
    $scoreClass = $score >= 85 ? 'accent-color' : ($score >= 70 ? 'yellow' : 'red');
    $timeless = ($c['timeless'] ?? false)
        ? '<span class="f6 accent-color bb b--accent pb1" title="' . htmlspecialchars($c['timeless_note'] ?? '') . '">TIMELESS</span>'
        : '';
    return '
    <a href="' . site_url('/car.php?id=' . urlencode($c['id'])) . '"
       class="link bg-white-05 br3 pa4 hover-bg-white-10 transition flex flex-column justify-between w-100 mw-33 mw4-l">
      <div>
        <div class="flex items-center justify-between mb2">
          <span class="f6 gray">' . (int)$c['year'] . '</span>
          ' . $timeless . '
        </div>
        <h2 class="f3 fw7 mb1 near-white">' . htmlspecialchars($c['make'] . ' ' . $c['model']) . '</h2>
        <p class="f6 gray mb3">' . htmlspecialchars($c['trim'] ?? '') . ' · ' . number_format($c['mileage_km']) . ' km · ' . htmlspecialchars($c['transmission']) . '</p>
      </div>
      <div class="flex items-end justify-between">
        <div>
          <div class="f6 gray">repairs/yr</div>
          <div class="fw7 near-white">' . number_format($c['avg_annual_repair_czk']) . ' Kč</div>
        </div>
        <div class="tr">
          <div class="f6 gray">longevity</div>
          <div class="fw7 f2 ' . $scoreClass . '">' . $score . '</div>
        </div>
      </div>
      <div class="mt3 pt3 bt b--dark-gray f6 flex justify-between">
        <span class="gray">' . number_format($c['price_czk']) . ' Kč</span>
        <span class="accent-color">view →</span>
      </div>
    </a>';
}
