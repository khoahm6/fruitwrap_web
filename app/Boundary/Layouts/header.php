<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | <?= e($config['brand']) ?></title>
  <meta name="description" content="<?= e($title) ?> — Bọc xốp trái cây, thông tin quy cách và tư vấn từ <?= e($config['brand']) ?>.">
  <meta name="theme-color" content="#174b35">
  <meta property="og:title" content="<?= e($title . ' | ' . $config['brand']) ?>">
  <meta property="og:description" content="Bọc xốp lưới và tư vấn đóng gói cho nhà vườn, cửa hàng trái cây.">
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/shop.css"><link rel="stylesheet" href="assets/pages.css"><script src="assets/app.js" defer></script><script src="assets/shop.js" defer></script>
</head>
<body>
<a class="skip" href="#noi-dung">Đến nội dung chính</a>
<div class="site-masthead"><div class="topbar"><div class="container"><span>Giải pháp đóng gói cho từng mùa trái ngon</span><span><?= $config['demo'] ? 'Website mẫu · Giá và hình ảnh minh họa' : 'Tư vấn quy cách theo nhu cầu' ?></span></div></div>
<header class="header"><div class="container nav-wrap">
  <a class="brand" href="index.php" aria-label="<?= e($config['brand']) ?> — Trang chủ"><img src="assets/favicon.svg" width="42" height="42" alt=""><span><?= e($config['brand']) ?><small>BAO BÌ TRÁI CÂY</small></span></a>
  <button class="menu-toggle" aria-expanded="false" aria-controls="navigation" type="button">Menu <span>☰</span></button>
  <nav id="navigation" aria-label="Điều hướng chính"><?php foreach ($navigation as $key=>[$url,$label]): ?><a href="<?= e($url) ?>" <?= $key===$current?'aria-current="page"':'' ?>><?= e($label) ?></a><?php endforeach; ?></nav>
  <a class="cart-link" href="cart.php" <?= $current==='cart'?'aria-current="page"':'' ?>>Giỏ hàng (<?= cart_count() ?>)</a>
</div></header>
<?php if ($admin): ?><?php
$adminSignedIn = admin_session_valid();
$notificationCounts = ['orders'=>0, 'leads'=>0];
if ($adminSignedIn) {
    global $shopState;
    $notificationCounts = array_map('count', admin_notifications($shopState));
}
?><nav class="admin-subnav container" aria-label="Điều hướng quản trị" <?= $adminSignedIn ? 'data-admin-notifications="admin-notifications.php"' : '' ?>><?php foreach (['admin.php'=>'Tư vấn','admin-products.php'=>'Sản phẩm & kho','admin-orders.php'=>'Đơn hàng','admin-settings.php'=>'Giao hàng & thanh toán'] as $url=>$label): ?><a href="<?= e($url) ?>" <?= basename($_SERVER['SCRIPT_NAME'] ?? '')===$url?'aria-current="page"':'' ?>><?= e($label) ?><?php $kind = ['admin-orders.php'=>'orders', 'admin.php'=>'leads'][$url] ?? null; if ($adminSignedIn && $kind): ?><span class="admin-badge" data-notification-badge="<?= e($kind) ?>" data-count="<?= $notificationCounts[$kind] ?>" aria-label="<?= $notificationCounts[$kind] ?> thông báo chưa đọc" <?= $notificationCounts[$kind] === 0 ? 'hidden' : '' ?>><?= $notificationCounts[$kind] > 99 ? '99+' : $notificationCounts[$kind] ?></span><?php endif; ?></a><?php endforeach; ?></nav><?php if ($adminSignedIn): ?><div class="admin-notification-toast" role="status" aria-live="polite" hidden><span data-notification-message></span> <a href="admin.php" data-notification-link="leads" hidden>Xem tư vấn</a> <a href="admin-orders.php" data-notification-link="orders" hidden>Xem đơn hàng</a></div><?php endif; ?><?php endif; ?>
</div>
<main id="noi-dung">
<?php if ($heading): ?><div class="container page-heading"><p><a href="index.php">Trang chủ</a> / <?= e($title) ?></p><h1><?= e($title) ?></h1></div><?php endif; ?>
