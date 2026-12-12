<?php

header('Referrer-Policy: no-referrer');
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$order = null;
if (preg_match('/^[a-f0-9]{48}$/D', $token) && isset($_SESSION['order_receipts'][$token])) {
    foreach ($shopState['orders'] as $item) if (hash_equals($item['token'], $token)) { $order = $item; break; }
}
if (!$order) { http_response_code(404); shop_header('Không tìm thấy đơn'); echo '<p>Đơn chỉ xem được trong trình duyệt đã đặt hàng. Liên hệ doanh nghiệp nếu cần hỗ trợ.</p>'; shop_footer(); exit; }
shop_header('Đơn hàng ' . $order['id']);
$quote = $order['quote'];

require dirname(__DIR__) . '/Boundary/Pages/order.php';
