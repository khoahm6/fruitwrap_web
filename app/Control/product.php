<?php

require_once dirname(__DIR__) . '/site.php';
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$product = $shopState['products'][$id] ?? null;
if (!$product || !$product['active']) {
    http_response_code(404); site_header('Không tìm thấy sản phẩm', 'products');
    echo '<section class="section container"><p>Sản phẩm không tồn tại hoặc đã ngừng hiển thị.</p><a class="button" href="products.php">Xem sản phẩm khác</a></section>';
    site_footer(); exit;
}
$variants = product_variants($shopState, $product);
site_header($product['name'], 'products');

require dirname(__DIR__) . '/Boundary/Pages/product.php';
