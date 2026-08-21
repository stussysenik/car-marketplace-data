<?php
/**
 * Router for PHP built-in server.
 * Serves static assets directly; delegates everything else to index.php.
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = urldecode($uri);

// Serve static assets directly
$assetDir = __DIR__ . '/assets';
if (preg_match('#^/assets/#', $uri)) {
    $file = __DIR__ . $uri;
    if (file_exists($file) && is_file($file)) {
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        $types = [
            'css' => 'text/css',
            'js'  => 'application/javascript',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'webp'=> 'image/webp',
            'woff'=> 'font/woff',
            'woff2'=> 'font/woff2',
        ];
        $mime = $types[$ext] ?? 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=86400');
        readfile($file);
        return true;
    }
    http_response_code(404);
    echo 'Asset not found';
    return true;
}

// Serve uploaded / data files if needed
if (preg_match('#^/data/#', $uri)) {
    $file = __DIR__ . $uri;
    if (file_exists($file) && is_file($file)) {
        header('Content-Type: application/octet-stream');
        readfile($file);
        return true;
    }
}

// Everything else → front controller
require __DIR__ . '/index.php';
