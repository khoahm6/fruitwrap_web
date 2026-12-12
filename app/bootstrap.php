<?php
declare(strict_types=1);
$config = require dirname(__DIR__) . '/config.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('Cache-Control: no-store');
ini_set('session.use_strict_mode', '1');
session_name('fruitwrap');
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path'=>'/']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
require_once __DIR__ . '/shop.php';
try { $shopState = shop_store(); $products = array_values(array_filter($shopState['products'], fn($p) => $p['active'])); }
catch (Throwable $error) { error_log($error->getMessage()); http_response_code(503); exit('Cửa hàng tạm thời không đọc được dữ liệu. Vui lòng thử lại sau.'); }
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_valid(): bool { return is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }
function field(string $name): string { return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : ''; }
function text_length(string $value): int {
    $length = preg_match_all('/./us', $value);
    return $length === false ? PHP_INT_MAX : $length;
}
function zalo_url(array $config): string {
    $phone = preg_replace('/\D/', '', $config['zalo_phone']);
    if (str_starts_with($phone, '0')) $phone = '84' . substr($phone, 1);
    return preg_match('/^84[35789]\d{8}$/D', $phone) ? 'https://zalo.me/' . $phone : '';
}
function phone_url(array $config): string { return preg_replace('/[^+0-9]/', '', $config['phone']); }
require_once __DIR__ . '/Entity/LeadRepository.php';
