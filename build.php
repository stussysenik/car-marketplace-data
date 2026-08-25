<?php
/**
 * Timeless — static-site generator (SSG).
 *
 * Renders the magazine home + every car detail to real, dependency-free
 * HTML in dist/. The magazine deck works fully offline: it reads an
 * embedded JSON payload and runs a vanilla CoverFlow controller, so no
 * PHP, htmx, or Alpine is needed to browse.
 *
 *   php build.php            → dist/
 *   php build.php --serve    → build, then preview at localhost:8900
 *
 * URLs are emitted clean and root-relative so the result runs on any
 * static host (Netlify, GitHub Pages, a CDN, Fly, a USB stick) with no
 * rewrite rules: car X → dist/car/X/index.html, visited as /car/X/.
 *
 * Trade-off, acknowledged: the filter bar needs the server, so in the
 * static build it's present but the deck itself is the browse surface
 * and works entirely client-side.
 */

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "build.php is a CLI tool. Run: php build.php\n");
    exit(1);
}

// Bootstrap the same services the app uses, so build() can enumerate cars
// and rewrite_car_links() runs in-process. Each *page* is still rendered in
// a fresh subprocess (see render_page) to avoid redeclare/exit pitfalls.
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Inventory.php';
require __DIR__ . '/src/CarService.php';
require __DIR__ . '/src/ReportService.php';
require __DIR__ . '/src/OpenspecService.php';

// Preload every car ONCE. The live app calls load_cars() per request and
// runs ~1040 SQL queries; for the build we materialize that to a temp file
// and point every render child at it (see load_cars()'s SSG fast-path).
// This turns a 1.3s/per-page DB slog into a 15ms file read.
function preload_cars_file(): string
{
    $cars = load_cars();
    $tmp = tempnam(sys_get_temp_dir(), 'timeless_cars_');
    file_put_contents($tmp, json_encode($cars, JSON_UNESCAPED_UNICODE));
    return $tmp;
}

$ROOT = __DIR__;
$DIST = $ROOT . '/dist';
$SERVE = in_array('--serve', $argv, true);

// Root-relative URLs: APP_URL unset → site_url('/car.php?id=X') = /car.php?id=X.
putenv('APP_URL');
unset($_ENV['APP_URL'], $_SERVER['APP_URL']);

// ---------------------------------------------------------------------------
// Renderer: fake one HTTP request through the real front controller and
// return the captured HTML. We reuse index.php's routing — same code path
// a visitor hits — so the static output is the live output.
// ---------------------------------------------------------------------------
function render_page(string $uri, array $query = [], ?string $carsFile = null): string
{
    // One fresh PHP process per page. This is how PHP is served anyway
    // (one request = one process), so the static output is byte-for-byte
    // what a visitor gets — and it avoids function-redeclaration fatals
    // and exit() calls tripping up an in-process loop.
    $qs = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    $cmd = [PHP_BINARY, __DIR__ . '/build_render.php', $uri];
    if ($qs !== '') {
        $cmd[] = $qs;
    }

    $env = $carsFile ? array_merge($_ENV, ['TIMLESS_CARS_FILE' => $carsFile]) : null;
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = proc_open($cmd, $descriptors, $pipes, null, $env);
    if (!$proc) {
        throw new RuntimeException("Failed to spawn renderer for {$uri}");
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($proc);

    if ($status !== 0 || $stdout === false) {
        $err = trim($stderr) ?: "exit status {$status}";
        throw new RuntimeException("Render failed for {$uri}: {$err}");
    }
    return $stdout;
}

function clean(string $s): string
{
    // Collapse the dev-only multiple blank lines; keep it readable.
    return preg_replace("/\n{3,}/", "\n\n", $s);
}

// Render a batch of pages concurrently. Each entry is
// ['uri'=>..., 'query'=>[...], 'id'=>...]; each gets its own process (so
// declarations/exits never collide). A bounded pool runs `$width` at once;
// we poll until each finishes, then return outputs keyed by job.
function render_parallel(array $jobs, ?callable $onProgress = null, ?string $carsFile = null): array
{
    $width = max(1, (int) (getenv('BUILD_JOBS') ?: min(8, max(1, (int) shell_exec('nproc 2>/dev/null') ?: 4))));
    $results = [];
    $running = []; // procHandle => job index
    $next = 0;
    $done = 0;
    $total = count($jobs);

    $spawn = function (int $idx) use ($jobs, &$running, $carsFile) {
        $job = $jobs[$idx];
        $qs = http_build_query($job['query'], '', '&', PHP_QUERY_RFC3986);
        $cmd = [PHP_BINARY, __DIR__ . '/build_render.php', $job['uri']];
        if ($qs !== '') {
            $cmd[] = $qs;
        }
        $pipes = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $env = $carsFile ? array_merge($_ENV, ['TIMLESS_CARS_FILE' => $carsFile]) : null;
        $proc = proc_open($cmd, $pipes, $pp, null, $env);
        fclose($pp[0]);
        stream_set_blocking($pp[1], false);
        stream_set_blocking($pp[2], false);
        $running[$idx] = [
            'proc' => $proc,
            'pipes' => $pp,
            'out' => '',
            'err' => '',
            'job' => $job,
        ];
    };

    // Prime the pool.
    while ($next < $total && $next < $width) {
        $spawn($next++);
    }

    while ($running) {
        usleep(20000); // 20ms poll — cheap, keeps CPU idle
        foreach ($running as $idx => &$r) {
            $status = proc_get_status($r['proc']);
            $r['out'] .= stream_get_contents($r['pipes'][1]) ?: '';
            $r['err'] .= stream_get_contents($r['pipes'][2]) ?: '';
            if ($status['running']) {
                continue;
            }
            // Finished.
            $r['out'] .= stream_get_contents($r['pipes'][1]) ?: '';
            $r['err'] .= stream_get_contents($r['pipes'][2]) ?: '';
            fclose($r['pipes'][1]);
            fclose($r['pipes'][2]);
            $exit = proc_close($r['proc']);
            $job = $r['job'];
            unset($running[$idx]);
            $done++;

            if ($exit !== 0 && ($r['out'] === false || $r['out'] === '')) {
                $err = trim($r['err']) ?: "exit {$exit}";
                throw new RuntimeException("Render failed for {$job['uri']}?id={$job['id']}: {$err}");
            }
            $results[] = ['id' => $job['id'], 'output' => $r['out']];
            if ($onProgress) {
                $onProgress($done, $total);
            }
            // Replenish the pool.
            if ($next < $total) {
                $spawn($next++);
            }
        }
        unset($r);
    }

    return $results;
}

// ---------------------------------------------------------------------------
function build(): void
{
    global $ROOT, $DIST;

    echo "→ Preparing dist/\n";
    if (is_dir($DIST)) {
        remove_dir($DIST);
    }
    mkdir($DIST, 0755, true);

    // Materialize the car dataset ONCE. Every render child reads this file
    // instead of running ~1040 SQL queries — the difference between a 2-min
    // build and a ~5s one.
    echo "→ Preloading car dataset\n";
    $carsFile = preload_cars_file();
    $total = count(load_cars($carsFile));

    // --- Home: magazine (the default view) -------------------------------
    echo "→ Rendering home (magazine)\n";
    $home = render_page('/', ['view' => 'magazine'], $carsFile);
    $home = rewrite_car_links($home);
    write_file($DIST . '/index.html', clean($home));

    // --- Car details -----------------------------------------------------
    // Rendered concurrently in a small process pool: each page is still one
    // fresh PHP process (correctness), but we run N at once (speed). The
    // pool is bounded so we don't fork-bomb a small machine.
    $jobs = [];
    foreach (load_cars($carsFile) as $c) {
        $jobs[] = ['uri' => '/car.php', 'query' => ['id' => $c['id']], 'id' => $c['id']];
    }
    echo "→ Rendering {$total} car detail pages\n";
    $results = render_parallel($jobs, function ($done, $total) {
        if ($done % 50 === 0 || $done === $total) {
            echo "   ✓ {$done}/{$total}\n";
        }
    }, $carsFile);

    foreach ($results as $job) {
        $html = rewrite_car_links($job['output']);
        $dir = $DIST . '/car/' . $job['id'];
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        write_file($dir . '/index.html', clean($html));
    }

    // --- Static content pages (server-rendered, no filters) ---------------
    $staticPages = [
        'analytics' => '/analytics',
        'methodology' => '/methodology',
        'faq' => '/faq',
        'terms' => '/terms',
        'privacy' => '/privacy',
        'openspecs' => '/openspecs',
    ];
    foreach ($staticPages as $name => $uri) {
        echo "→ Rendering {$name}\n";
        $html = render_page($uri, [], $carsFile);
        $html = rewrite_car_links($html);
        write_file($DIST . '/' . $name . '.html', clean($html));
    }

    // --- Assets (css, js, car photos) ------------------------------------
    echo "→ Copying assets\n";
    copy_dir($ROOT . '/assets', $DIST . '/assets');

    // --- robots.txt + sitemap.xml ----------------------------------------
    echo "→ Rendering robots.txt + sitemap.xml\n";
    write_file($DIST . '/robots.txt', rewrite_car_links(render_page('/robots.txt', [], $carsFile)));
    write_file($DIST . '/sitemap.xml', rewrite_car_links(render_page('/sitemap.xml', [], $carsFile)));

    // --- A tiny .htaccess so Apache serves /car/X/ cleanly --------------
    write_file($DIST . '/.htaccess', apache_rewrite_rules());

    // --- Tidy up the temp dataset ----------------------------------------
    @unlink($carsFile);

    echo "\n✔ Build complete → dist/ (index.html + {$total}/car pages + assets)\n";
    echo "  Preview: php -S localhost:8900 -t dist/\n";
}

// Rewrite every /car.php?id=X → /car/X/ (root-relative, works at any depth).
// This pattern is used ONLY for car links in this app (href, the embedded
// JSON url field, canonical tags), so a global replace is safe — and it
// covers the JS renderDetail() "Open dossier" links in the static build,
// which a narrow href-only regex would miss.
function rewrite_car_links(string $html): string
{
    return preg_replace_callback(
        '#/car\.php\?id=([^"&\s<>]+)#',
        function ($m) {
            $id = urldecode($m[1]);
            return '/car/' . $id . '/';
        },
        $html
    );
}

function write_file(string $path, string $content): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($path, $content);
}

function remove_dir(string $dir): void
{
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($dir);
}

function copy_dir(string $src, string $dst): void
{
    if (!is_dir($src)) return;
    if (!is_dir($dst)) mkdir($dst, 0755, true);
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($items as $item) {
        $target = $dst . '/' . $items->getSubPathName();
        if ($item->isDir()) {
            if (!is_dir($target)) mkdir($target, 0755, true);
        } else {
            copy($item->getPathname(), $target);
        }
    }
}

function apache_rewrite_rules(): string
{
    return <<<'HTACCESS'
# No PHP here — just clean URLs and sane caching for a static car site.
RewriteEngine On

# /car/X → /car/X/index.html (only when the folder/file exists)
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^car/([A-Za-z0-9._-]+)/?$ /car/$1/index.html [L]

# Cache assets aggressively; HTML revalidated.
<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType text/css "access plus 1 month"
  ExpiresByType application/javascript "access plus 1 month"
  ExpiresByType image/jpeg "access plus 1 month"
  ExpiresByType image/jpg  "access plus 1 month"
  ExpiresByType text/html "access plus 0 seconds"
</IfModule>
HTACCESS;
}

// ---------------------------------------------------------------------------
if ($SERVE) {
    build();
    echo "\n→ Preview server: http://localhost:8900  (Ctrl+C to stop)\n";
    passthru('php -S localhost:8900 -t ' . escapeshellarg($DIST));
} else {
    build();
}
