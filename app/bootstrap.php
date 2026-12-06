<?php
declare(strict_types=1);
$config = require dirname(__DIR__) . '/config.php';
$products = require __DIR__ . '/products.php';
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
function leads_path(): string { global $config; return $config['storage_dir'] . '/leads.jsonl'; }
function read_leads(): array {
    if (!is_file(leads_path())) return [];
    $file = fopen(leads_path(), 'rb');
    if (!$file) throw new RuntimeException('Không thể đọc dữ liệu.');
    $rows = [];
    try {
        if (!flock($file, LOCK_SH)) throw new RuntimeException('Không thể khóa dữ liệu.');
        while (($line = fgets($file)) !== false) {
            $row = json_decode($line, true);
            if (is_array($row)) $rows[] = $row;
        }
    } finally { flock($file, LOCK_UN); fclose($file); }
    return array_reverse($rows);
}
function save_lead(array $lead): void {
    global $config;
    if (!is_dir($config['storage_dir']) && !mkdir($config['storage_dir'], 0700, true)) throw new RuntimeException('Không thể tạo nơi lưu dữ liệu.');
    $file = fopen(leads_path(), 'c+b');
    if (!$file) throw new RuntimeException('Không thể lưu dữ liệu.');
    try {
        if (!flock($file, LOCK_EX)) throw new RuntimeException('Không thể khóa dữ liệu.');
        while (($line = fgets($file)) !== false) {
            $row = json_decode($line, true);
            if ($row && ($row['ip_hash'] ?? '') === $lead['ip_hash'] && time() - (int)$row['timestamp'] < 60) {
                throw new DomainException('Bạn vừa gửi yêu cầu. Vui lòng chờ một phút trước khi gửi lại.');
            }
        }
        $data = json_encode($lead, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        fseek($file, 0, SEEK_END);
        $offset = ftell($file);
        if (fwrite($file, $data) !== strlen($data) || !fflush($file)) {
            ftruncate($file, $offset);
            throw new RuntimeException('Không thể hoàn tất lưu dữ liệu.');
        }
    } finally { flock($file, LOCK_UN); fclose($file); }
}
