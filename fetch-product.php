<?php
require __DIR__ . '/vendor/autoload.php';

use Spatie\Browsershot\Browsershot;

header("Content-Type: application/json; charset=utf-8");

$url = isset($_GET['url']) ? trim($_GET['url']) : null;
if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
    echo json_encode(['error' => 'Invalid or missing URL']);
    exit;
}

try {
    // Load the page in headless Chromium
    $html = Browsershot::url($url)
        ->noSandbox()  // needed on Windows sometimes
        ->bodyHtml();

    $data = [
        'title' => null,
        'price' => null,
        'image' => null,
    ];

    // Title
    if (preg_match('/<span id="productTitle"[^>]*>(.*?)<\/span>/is', $html, $m)) {
        $data['title'] = trim(html_entity_decode($m[1]));
    }

    // Price
    if (preg_match('/<span id="priceblock_ourprice"[^>]*>(.*?)<\/span>/is', $html, $m)) {
        $data['price'] = trim($m[1]);
    } elseif (preg_match('/<span id="priceblock_dealprice"[^>]*>(.*?)<\/span>/is', $html, $m)) {
        $data['price'] = trim($m[1]);
    }

    // Image
    if (preg_match('/"large":"(https?:\\\\\/\\\\\/[^"]+)"/', $html, $m)) {
        $data['image'] = stripslashes($m[1]);
    }

    $data['url'] = $url;
    $data['platform'] = 'amazon';

    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch', 'message' => $e->getMessage()]);
}
