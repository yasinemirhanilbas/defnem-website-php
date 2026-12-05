<?php
require_once __DIR__ . '/config.php';

$db = get_db();
$content = get_content();
$slug = $_GET['slug'] ?? '';
$product = get_by_slug($db, $slug);

if (!$product || !product_is_active($product)) {
    http_response_code(404);
    echo render_not_found($db, $content);
    exit;
}

echo render_product_page($db, $content, $product, get_related($db, $product, 4));
