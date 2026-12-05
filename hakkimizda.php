<?php
require_once __DIR__ . '/config.php';
echo render_about_page(get_db(), get_content());
