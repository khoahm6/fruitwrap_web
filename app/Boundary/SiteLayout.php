<?php
declare(strict_types=1);

function site_header(string $title, string $current, bool $heading = true, bool $admin = false): void {
    global $config;
    $zalo = zalo_url($config);
    $navigation = ['home'=>['index.php','Trang chủ'], 'products'=>['products.php','Sản phẩm'], 'about'=>['about.php','Giới thiệu'], 'guide'=>['guide.php','Cách chọn xốp'], 'faq'=>['faq.php','Giải đáp'], 'contact'=>['contact.php','Tư vấn']];
    require __DIR__ . '/Layouts/header.php';
}

function site_footer(): void {
    global $config;
    $zalo = zalo_url($config);
    require __DIR__ . '/Layouts/footer.php';
}
