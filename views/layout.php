<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title ?? 'Timeless — know the car you buy') ?></title>
  <meta name="description" content="Know which car to buy by what it costs to keep alive to 200,000 km. Repair cost, common failures, longevity. Prague.">
  <!-- Tachyons via CDN: zero build step -->
  <link rel="stylesheet" href="https://unpkg.com/tachyons@4.12.0/css/tachyons.min.css">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="bg-near-black near-white sans-serif lh-copy">
  <header class="bg-black-90 ph4 pv3 bb b--dark-gray">
    <div class="mw9 center flex items-center justify-between">
      <a href="/" class="link near-white f3 fw7 flex items-center gap2">
        <span class="accent-color">◆</span> timeless
      </a>
      <nav class="f6 gray flex gap3 items-center">
        <a href="/openspecs" class="link gray hover-white">/openspecs</a>
        <span class="gray">·</span>
        <a href="/api/cars" class="link gray hover-white">/api/cars</a>
        <span class="gray">·</span>
        <span class="gray">Prague</span>
      </nav>
    </div>
  </header>

  <main class="mw9 center ph4 pv4">
    <?= $content ?>
  </main>

  <footer class="mw9 center ph4 pv4 mt4 bt b--dark-gray f6 gray">
    Timeless — repair costs are researched estimates; longevity is model-derived, not per-VIN. Seed data for demo.
  </footer>

  <!-- htmx + Alpine, CDN -->
  <script src="https://unpkg.com/htmx.org@1.9.12"></script>
  <script defer src="https://unpkg.com/alpinejs@3.13.5/dist/cdn.min.js"></script>
  <script src="/assets/app.js"></script>
</body>
</html>
