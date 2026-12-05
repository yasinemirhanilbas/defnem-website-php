<?php
require_once __DIR__ . '/config.php';
http_response_code(404);
echo render_not_found(get_db(), get_content());
