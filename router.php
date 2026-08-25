<?php
/**
 * Dev router: serve static files directly, fall back to front controller.
 * `php -S 127.0.0.1:8123 router.php`
 *
 * Static assets (css/js/images) keep their real MIME types so ES modules load.
 * Everything else routes through index.php → real query-param URLs.
 */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = realpath(__DIR__ . $uri);

// Serve existing static files (and real PHP pages like car.php) directly.
if ($uri !== '/' && $path !== false && is_file($path)) {
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mime = [
        'css'  => 'text/css',
        'js'   => 'text/javascript',
        'mjs'  => 'text/javascript',
        'json' => 'application/json',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'webp' => 'image/webp',
        'ico'  => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
    ];
    if (isset($mime[$ext])) {
        header('Content-Type: ' . $mime[$ext] . '; charset=UTF-8');
    }
    readfile($path);
    exit;
}

// Front controller for all virtual routes.
require __DIR__ . '/index.php';
