<?php
require_once dirname(__DIR__) . '/site.php';
try { $catalog = catalog_request($shopState, $_GET); }
catch (DomainException $exception) {
    http_response_code(404); site_header('Không tìm thấy danh mục', 'products');
    echo '<section class="section container"><p>'.e($exception->getMessage()).'</p><a class="button" href="products.php">Xem danh mục</a></section>';
    site_footer(); return;
}
extract($catalog);
site_header($category === '' ? 'Danh mục sản phẩm' : $categories[$category]['name'], 'products');
require dirname(__DIR__) . '/Boundary/Pages/products.php';
