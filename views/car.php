<?php
/**
 * Car detail: repair profile + year-by-year projection to 200k + similar cars.
 * All numbers come from CarService; this view only renders.
 */
ob_start();
?>

<a href="/" class="link gray f6 mb4 db">← all cars</a>

<!-- Header -->
<section class="bg-white-05 br3 pa5 mb4">
  <div class="flex flex-wrap items-start justify-between gap4">
    <div>
      <div class="flex items-center gap2 mb2">
        <span class="f6 gray"><?= (int)$car['year'] ?></span>
        <?php if ($car['timeless']): ?>
          <span class="f6 accent-color bb b--accent pb1"
                title="<?= htmlspecialchars($car['timeless_note'] ?? '') ?>">TIMELESS</span>
        <?php endif; ?>
      </div>
      <h1 class="f1 fw7 mb2"><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h1>
      <p class="f4 gray"><?= htmlspecialchars($car['trim'] ?? '') ?></p>
      <p class="f5 silver mt2">
        <?= number_format($car['mileage_km']) ?> km ·
        <?= htmlspecialchars($car['transmission']) ?> ·
        <?= htmlspecialchars($car['fuel']) ?>
      </p>
    </div>
    <div class="tr">
      <div class="f6 gray">asking</div>
      <div class="f1 fw7 near-white"><?= number_format($car['price_czk']) ?> Kč</div>
    </div>
  </div>

  <!-- At-a-glance stats -->
  <div class="flex flex-wrap gap5 mt4 pt4 bt b--dark-gray">
    <div>
      <div class="f6 gray">Longevity</div>
      <div class="f1 fw7 <?= $car['longevity_score'] >= 85 ? 'accent-color' : ($car['longevity_score'] >= 70 ? 'yellow' : 'red') ?>">
        <?= $car['longevity_score'] ?>
      </div>
    </div>
    <div>
      <div class="f6 gray">Avg repairs / yr</div>
      <div class="f1 fw7 near-white"><?= number_format($car['avg_annual_repair_czk']) ?> Kč</div>
    </div>
    <div>
      <div class="f6 gray">Cost to 200k km</div>
      <div class="f1 fw7 near-white"><?= number_format($projection['total_remaining_czk']) ?> Kč</div>
    </div>
    <div>
      <div class="f6 gray">km to 200k</div>
      <div class="f1 fw7 near-white"><?= number_format($projection['km_remaining']) ?></div>
    </div>
  </div>
</section>

<?php if ($car['timeless']): ?>
<section class="bg-accent-dark br3 pa4 mb4">
  <p class="f5 near-white mb0">
    <span class="fw7 accent-color">Why it's timeless:</span>
    <?= htmlspecialchars($car['timeless_note'] ?? '') ?>
  </p>
</section>
<?php endif; ?>

<!-- Common failures -->
<section class="mb5">
  <h2 class="f3 fw7 mb3">Common failures</h2>
  <div class="bg-white-05 br3 overflow-hidden">
    <table class="f6 w-100 collapse">
      <thead>
        <tr class="bg-black-90 gray">
          <th class="tl pa3">Part</th>
          <th class="tr pa3">Typical @</th>
          <th class="tr pa3">Cost</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($car['common_failures'] as $i => $fl): ?>
          <tr class="b--dark-gray bb <?= $i % 2 ? 'bg-white-02' : '' ?>">
            <td class="pa3 near-white fw6"><?= htmlspecialchars($fl['part']) ?></td>
            <td class="pa3 tr silver"><?= number_format($fl['trigger_km']) ?> km</td>
            <td class="pa3 tr near-white"><?= number_format($fl['cost_czk']) ?> Kč</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Year-by-year projection (Alpine: toggle detail) -->
<section class="mb5" x-data="{ open: true }">
  <div class="flex items-center justify-between mb3">
    <h2 class="f3 fw7">Cost projection to 200,000 km</h2>
    <button @click="open = !open"
            class="f6 link gray hover-white pa2 ba b--dark-gray br2">
      <span x-text="open ? 'hide' : 'show'"></span>
    </button>
  </div>

  <p class="f5 gray mb3">
    From <?= number_format($car['mileage_km']) ?> km, at
    <input type="number" value="<?= $annual_km ?>" step="1000" min="1000"
           class="input-reset ba b--dark-gray bg-near-black near-white pa1 br1 w3 tc"
           onchange="window.location.href='<?= site_url('/car.php') ?>?id=<?= urlencode($car['id']) ?>&annual_km='+this.value">
    km/yr → <?= $projection['years_to_target'] ?> years to 200k.
  </p>

  <div x-show="open" class="flex flex-wrap gap3">
    <?php if (empty($projection['by_year'])): ?>
      <p class="f5 green">No major failures expected before 200k. Buy it.</p>
    <?php endif; ?>
    <?php foreach ($projection['by_year'] as $yr): ?>
      <div class="bg-white-05 br3 pa3 flex-grow-1" style="min-width: 12rem;">
        <div class="flex justify-between mb2">
          <span class="f6 gray">year <?= $yr['year'] ?></span>
          <span class="f6 fw7 near-white"><?= number_format($yr['year_total_czk']) ?> Kč</span>
        </div>
        <ul class="list pl0 mb0">
          <?php foreach ($yr['items'] as $it): ?>
            <li class="f6 silver flex justify-between">
              <span><?= htmlspecialchars($it['part']) ?></span>
              <span class="gray"><?= number_format($it['trigger_km']) ?> km</span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Similar cars -->
<section class="mb5">
  <h2 class="f3 fw7 mb3">Similar cars <span class="f6 gray fw4">(by cost-to-own + failure pattern)</span></h2>
  <div class="flex flex-wrap gap3">
    <?php foreach ($similar as $s): ?>
      <?php $sc = $s['car'];
        $scoreClass = $sc['longevity_score'] >= 85 ? 'accent-color' : ($sc['longevity_score'] >= 70 ? 'yellow' : 'red'); ?>
      <a href="<?= site_url('/car.php?id=' . urlencode($sc['id'])) ?>"
         class="link bg-white-05 br3 pa4 hover-bg-white-10 transition w-100 mw-25 mw3-l">
        <div class="f6 gray mb1"><?= (int)$sc['year'] ?></div>
        <div class="f4 fw7 near-white mb2"><?= htmlspecialchars($sc['make'] . ' ' . $sc['model']) ?></div>
        <div class="flex justify-between f6">
          <span class="gray"><?= number_format($sc['avg_annual_repair_czk']) ?> Kč/yr</span>
          <span class="<?= $scoreClass ?> fw7"><?= $sc['longevity_score'] ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- API callout -->
<section class="bg-black-90 br3 pa4 mt6">
  <p class="f6 gray mb2">API</p>
  <code class="f6 green">
    GET <?= site_url('/api/car.php?id=' . urlencode($car['id'])) ?>
  </code>
</section>

<?php
$content = ob_get_clean();
$title = htmlspecialchars($car['make'] . ' ' . $car['model']) . ' — Timeless';
require __DIR__ . '/layout.php';
