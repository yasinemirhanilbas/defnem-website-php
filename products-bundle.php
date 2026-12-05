<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/javascript; charset=UTF-8');
echo build_products_js_bundle(get_db());
