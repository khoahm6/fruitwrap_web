<?php

require_once dirname(__DIR__) . '/site.php';
$zalo = zalo_url($config);
$errors = $_SESSION['errors'] ?? []; $old = $_SESSION['old'] ?? []; $success = $_SESSION['success'] ?? false;
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['success']);
$requested = is_string($_GET['product'] ?? null) ? $_GET['product'] : '';
if (!isset($old['product']) && in_array($requested, array_column($products, 'id'), true)) $old['product'] = $requested;
function old(string $key, string $fallback = ''): string { global $old; return e($old[$key] ?? $fallback); }
site_header('Tư vấn & liên hệ', 'contact');

require dirname(__DIR__) . '/Boundary/Pages/contact.php';
