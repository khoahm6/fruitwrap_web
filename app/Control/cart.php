<?php

$_SESSION['cart'] ??= [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_required();
    try {
        $cart = $_SESSION['cart'];
        $action = field('action'); $id = field('product_id');
        if ($action === 'add') {
            $quantity = positive_int(field('quantity'));
            $product = $shopState['products'][$id] ?? null;
            if (!$product || !$product['active'] || $product['price'] === null) throw new DomainException('Sản phẩm này chỉ nhận yêu cầu báo giá hoặc đã ngừng bán.');
            $quantity += $cart[$id] ?? 0;
            if ($quantity > $product['stock'] || $quantity > 1000000) throw new DomainException('Số lượng vượt tồn kho hiện có.');
            $cart[$id] = $quantity; flash('Đã thêm sản phẩm vào giỏ hàng.');
        } elseif ($action === 'remove') { unset($cart[$id]); flash('Đã xóa sản phẩm khỏi giỏ.'); }
        elseif ($action === 'update') {
            $quantities = $_POST['quantity'] ?? [];
            if (!is_array($quantities)) throw new DomainException('Dữ liệu giỏ hàng không hợp lệ.');
            foreach ($cart as $productId=>$previous) {
                $quantity = positive_int(is_string($quantities[$productId] ?? null) ? $quantities[$productId] : '', 0);
                if ($quantity === 0) { unset($cart[$productId]); continue; }
                $product = $shopState['products'][$productId] ?? null;
                if (!$product || !$product['active'] || $product['price'] === null || $quantity > $product['stock']) throw new DomainException('Sản phẩm không khả dụng hoặc vượt tồn kho. Nhập 0 để xóa sản phẩm.');
                $cart[$productId] = $quantity;
            }
            flash('Đã cập nhật giỏ hàng.');
        } else throw new DomainException('Thao tác không hợp lệ.');
        $_SESSION['cart'] = $cart;
        unset($_SESSION['checkout_nonce']);
    } catch (DomainException $error) { flash($error->getMessage(), 'error'); }
    header('Location: cart.php', true, 303); exit;
}
shop_header('Giỏ hàng');

require dirname(__DIR__) . '/Boundary/Pages/cart.php';
