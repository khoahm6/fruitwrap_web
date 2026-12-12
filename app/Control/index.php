<?php

require_once dirname(__DIR__) . '/site.php';
// PHP's development server can fall back to index.php for missing paths.
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if (!in_array($requestPath, [$basePath . '/', $basePath . '/index.php'], true)) {
    http_response_code(404); exit('Không tìm thấy trang.');
}
site_header('Nâng niu từng trái ngon', 'home', false);

require dirname(__DIR__) . '/Boundary/Pages/index.php';
