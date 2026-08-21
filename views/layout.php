<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title ?? 'Timeless — know the car you buy') ?></title>
  <meta name="description" content="Know which car to buy by what it actually costs to keep alive to 200,000 km. Repair cost, common failures, longevity. Prague.">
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
        <a href="/analytics">analytics</a>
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
      <span>Timeless — repair costs are researched estimates; longevity is model-derived.</span>
      <span><?= date('Y') ?> · Prague</span>
    </div>
  </footer>

  <script src="https://unpkg.com/htmx.org@1.9.12"></script>
  <script defer src="https://unpkg.com/alpinejs@3.13.5/dist/cdn.min.js"></script>
  <script src="/assets/app.js"></script>
</body>
</html>
