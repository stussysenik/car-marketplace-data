<?php
/**
 * SSG page renderer — one page, one process.
 *
 * Called by build.php for each URL. A fresh process per page means:
 *  - function declarations never collide (no redeclare fatal)
 *  - exit() inside page_robots()/page_sitemap() just ends this one render
 *  - output is exactly what a visitor gets, captured to stdout
 *
 * Usage: php build_render.php <uri> [query-string]
 *   php build_render.php /view=magazine
 *   php build_render.php /car.php id=lexus-rx350-2013-exec
 */

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "Internal renderer for build.php — CLI only.\n");
    exit(1);
}

$uri = $argv[1] ?? '/';
$qs = $argv[2] ?? '';

$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = [];
if ($qs !== '') {
    parse_str($qs, $_GET);
}
$_POST = [];
unset($_SERVER['HTTP_HX_REQUEST']);

// Root-relative output for a static host.
putenv('APP_URL');
unset($_ENV['APP_URL'], $_SERVER['APP_URL']);

// SSG fast-path: if the builder preloaded the car dataset, point load_cars()
// at that temp file so this render skips ~1040 SQL queries. See CarService.
if (!empty($_ENV['TIMLESS_CARS_FILE'])) {
    $GLOBALS['TIMLESS_CARS_FILE'] = $_ENV['TIMLESS_CARS_FILE'];
}

// With the dataset preloaded, this render never touches the database — so
// skip seed_from_json(), which otherwise runs ~624 migration queries every
// page (1.1s of pure waste). See index.php.
putenv('TIMLESS_SSG=1');

require __DIR__ . '/index.php';
