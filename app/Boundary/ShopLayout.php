<?php
declare(strict_types=1);

function shop_notices(): void {
    if (isset($_SESSION['shop_flash'])) {
        [$text,$type] = $_SESSION['shop_flash']; unset($_SESSION['shop_flash']);
        echo '<div class="notice '.e($type).'" role="status">'.e($text).'</div>';
    }
}
function shop_header(string $title, bool $admin = false): void {
    require_once __DIR__ . '/SiteLayout.php';
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $current = in_array($script, ['cart.php','checkout.php','order.php'], true) ? 'cart' : '';
    site_header($title, $current, false, $admin);
    echo '<div class="shop-shell"><h1>'.e($title).'</h1>';
    shop_notices();
}
function shop_footer(): void {
    echo '</div>';
    site_footer();
}
