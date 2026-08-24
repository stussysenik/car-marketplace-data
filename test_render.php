<?php
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_GET = [];
ob_start();
try {
    require __DIR__ . '/index.php';
} catch (Throwable $e) {
    echo "\nERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}
$html = ob_get_clean();
echo "bytes: " . strlen($html) . "\n";
echo "data-search-combobox: " . (str_contains($html, 'data-search-combobox') ? 'yes' : 'no') . "\n";
echo "data-hints present: " . (str_contains($html, "data-hints='") ? 'yes' : 'no') . "\n";
echo "data-part=input: " . (str_contains($html, 'data-part="input"') ? 'yes' : 'no') . "\n";
echo "data-part=content: " . (str_contains($html, 'data-part="content"') ? 'yes' : 'no') . "\n";
echo "zag.js script: " . (str_contains($html, 'zag.js') ? 'yes' : 'no') . "\n";
echo "real <a href=?preset: " . (str_contains($html, 'preset=snipe') ? 'yes' : 'no') . "\n";
echo "view=list link: " . (str_contains($html, 'view=list') ? 'yes' : 'no') . "\n";
if (preg_match("/data-hints='([^']*)'/", $html, $m)) {
    $hints = json_decode(htmlspecialchars_decode($m[1]), true);
    echo "hints count: " . count($hints) . "\n";
    echo "first 3: ";
    foreach (array_slice($hints, 0, 3) as $h) echo "[$h[group]] $h[label]  ";
    echo "\n";
}
echo "bug check: " . (preg_match('/Fatal error|undefined function qs/', $html) ? 'BUG' : 'clean') . "\n";
