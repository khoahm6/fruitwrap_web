<?php

$_SESSION['checkout_key'] ??= bin2hex(random_bytes(32));
$_SESSION['checkout_nonce'] ??= bin2hex(random_bytes(24));
$customer = ['name'=>'','phone'=>'','address'=>'','note'=>'','delivery'=>'standard','payment'=>'cod'];
$customer = array_replace($customer, $_SESSION['checkout_old'] ?? []);
$errors = []; $quote = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_required();
    foreach (array_keys($customer) as $key) $customer[$key] = field($key);
    $_SESSION['checkout_old'] = $customer;
    if (field('action') === 'place') {
        // A repeated POST returns the same receipt without decrementing stock again.
        $nonce = field('nonce');
        foreach ($shopState['orders'] as $order) {
            if (isset($_SESSION['order_receipts'][$order['token']]) && hash_equals($order['nonce'], $nonce)) {
                header('Location: order.php?token=' . $order['token'], true, 303); exit;
            }
        }
        if (!hash_equals($_SESSION['checkout_nonce'], $nonce)) $errors[] = 'Phiên đặt hàng đã thay đổi. Kiểm tra lại đơn trước khi gửi.';
        if (text_length($customer['name']) < 2 || text_length($customer['name']) > 80) $errors[] = 'Họ tên phải có từ 2 đến 80 ký tự.';
        $customer['phone'] = preg_replace('/[\s.()-]/', '', $customer['phone']);
        if (!preg_match('/^(?:0|\+?84)[35789]\d{8}$/D', $customer['phone'])) $errors[] = 'Số điện thoại di động Việt Nam không hợp lệ.';
        if (text_length($customer['address']) > 500 || ($customer['delivery'] !== 'pickup' && text_length($customer['address']) < 10)) $errors[] = 'Nhập địa chỉ nhận hàng đầy đủ (10–500 ký tự).';
        if (text_length($customer['note']) > 1000) $errors[] = 'Ghi chú tối đa 1.000 ký tự.';
        if (field('consent') !== '1') $errors[] = 'Vui lòng đồng ý điều kiện đặt hàng và sử dụng thông tin giao hàng.';
        if (field('website') !== '') $errors[] = 'Yêu cầu không hợp lệ.';
        if (!$errors) {
            try {
                $order = shop_store(function (&$state) use ($customer, $nonce) { return place_order($state, $_SESSION['cart'] ?? [], $customer, $nonce, field('quote')); });
                $_SESSION['order_receipts'][$order['token']] = true;
                $_SESSION['cart'] = [];
                unset($_SESSION['checkout_nonce'], $_SESSION['checkout_old']);
                header('Location: order.php?token=' . $order['token'], true, 303); exit;
            } catch (DomainException $error) { $errors[] = $error->getMessage(); }
              catch (Throwable $error) { error_log($error->getMessage()); $errors[] = 'Không lưu được đơn. Chưa ghi nhận đơn thành công; hãy thử lại.'; }
        }
    }
}
try { $quote = cart_quote($shopState, $_SESSION['cart'] ?? [], $customer['delivery']); }
catch (DomainException $error) { $errors[] = $error->getMessage(); }
$settings = $shopState['settings'];
if (!$settings['cod_enabled'] && $customer['payment'] === 'cod' && bank_ready($settings)) $customer['payment'] = 'bank';
shop_header('Thông tin đặt hàng');

require dirname(__DIR__) . '/Boundary/Pages/checkout.php';
