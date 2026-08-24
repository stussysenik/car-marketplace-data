<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title ?? 'Timeless — know the car you buy') ?></title>
  <meta name="description" content="Know what a used car will cost before you commit. Timeless maps repair risk, longevity, price context, and total cost to 200,000 km.">
  <meta property="og:title" content="<?= htmlspecialchars($title ?? 'Timeless — know the car you buy') ?>">
  <meta property="og:description" content="Repair risk, longevity, price context, and total cost to 200,000 km — before you commit to a used car.">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= site_url($_SERVER['REQUEST_URI'] ?? '/') ?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="canonical" href="<?= site_url(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) ?>">
  <link rel="stylesheet" href="https://unpkg.com/tachyons@4.12.0/css/tachyons.min.css">
  <link rel="stylesheet" href="/assets/app.css">
  <script>
    (function() {
      var t = localStorage.getItem('theme');
      if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
</head>
<body>
  <header class="site-header">
    <div class="container">
      <a href="/" class="site-logo">timeless<span>.</span></a>
      <nav class="site-nav">
        <a href="/">feed</a>
        <a href="/analytics">analytics</a>
        <a href="/methodology">methodology</a>
        <a href="/faq">buyer report · 299 Kč</a>
        <a href="/openspecs">specs</a>
        <a href="/api/cars">api</a>
        <a href="/health">health</a>
        <button class="theme-toggle" onclick="var h=document.documentElement,t=h.getAttribute('data-theme')==='dark'?'light':'dark';h.setAttribute('data-theme',t);localStorage.setItem('theme',t)" aria-label="Toggle theme">◐</button>
      </nav>
    </div>
  </header>

  <main class="container">
    <?= $content ?>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="u-flex u-flex-between u-flex-wrap" style="gap:var(--space-3);margin-bottom:var(--space-2)">
        <span>Timeless — deterministic automotive intelligence. Prague, CZ.</span>
        <div class="u-flex u-gap-3 text-xs">
          <a href="/methodology">Methodology</a>
          <a href="/faq">FAQ</a>
          <a href="/terms">Terms & Refunds</a>
          <a href="/privacy">Privacy</a>
        </div>
      </div>
      <div class="text-tertiary text-xs">
        Repair costs are researched estimates; longevity is model-derived. Not an on-site physical inspection. · <?= date('Y') ?>
      </div>
    </div>
  </footer>


  <script src="https://unpkg.com/htmx.org@1.9.12"></script>
  <script defer src="https://unpkg.com/alpinejs@3.13.5/dist/cdn.min.js"></script>
  <script src="/assets/app.js"></script>
  <script type="module" src="/assets/zag.js"></script>
</body>
</html>
