<?php
declare(strict_types=1);

function money(int $amount): string { return number_format($amount, 0, ',', '.') . 'đ'; }
function positive_int(string $value, int $min = 1, int $max = 1000000): int {
    if (!preg_match('/^\d{1,10}$/D', $value) || (int)$value < $min || (int)$value > $max) throw new DomainException("Số phải từ $min đến $max.");
    return (int)$value;
}
function cart_count(): int { return array_sum($_SESSION['cart'] ?? []); }
function cart_quote(array $state, array $cart, string $delivery): array {
    $lines = []; $subtotal = 0; $units = 0;
    foreach ($cart as $id=>$qty) {
        $product = $state['products'][$id] ?? null;
        if (!$product || !$product['active'] || $product['price'] === null) throw new DomainException('Một sản phẩm không còn được bán. Vui lòng cập nhật giỏ hàng.');
        if (!is_int($qty) || $qty < 1 || $qty > 1000000) throw new DomainException('Số lượng trong giỏ không hợp lệ.');
        if ($qty > $product['stock']) throw new DomainException($product['name'] . ': chỉ còn ' . $product['stock'] . ' ' . product_unit($product) . '. Vui lòng giảm số lượng hoặc xóa khỏi giỏ.');
        $line = ['id'=>$id, 'name'=>$product['name'], 'code'=>$product['code'], 'price'=>$product['price'], 'unit'=>product_unit($product), 'quantity'=>$qty, 'total'=>$product['price']*$qty];
        $lines[] = $line; $subtotal += $line['total']; $units += $qty;
    }
    if (!$lines) throw new DomainException('Giỏ hàng đang trống.');
    $settings = $state['settings'];
    if (!in_array($delivery, ['standard','pickup'], true) || ($delivery === 'pickup' && !$settings['pickup_enabled'])) throw new DomainException('Phương thức nhận hàng không khả dụng.');
    $shipping = $delivery === 'pickup' ? 0 : $settings['shipping_base'] + intdiv(max(0, $units-1), $settings['shipping_units']) * $settings['shipping_step'];
    if ($settings['free_shipping_min'] > 0 && $subtotal >= $settings['free_shipping_min']) $shipping = 0;
    return ['lines'=>$lines, 'subtotal'=>$subtotal, 'shipping'=>$shipping, 'total'=>$subtotal+$shipping, 'units'=>$units, 'delivery'=>$delivery];
}
function quote_signature(array $quote): string { return hash_hmac('sha256', json_encode($quote, JSON_THROW_ON_ERROR), $_SESSION['checkout_key']); }
function bank_ready(array $settings): bool { return trim($settings['bank_name']) !== '' && trim($settings['bank_account']) !== '' && trim($settings['bank_holder']) !== ''; }
function order_statuses(): array { return ['new'=>'Mới đặt','confirmed'=>'Đã xác nhận','shipping'=>'Đang giao','completed'=>'Hoàn tất','cancelled'=>'Đã hủy']; }
function payment_statuses(): array { return ['pending'=>'Chưa thanh toán','paid'=>'Đã thu tiền','refunded'=>'Đã hoàn tiền']; }
function stock_movement(array &$state, string $id, int $delta, string $reason): void {
    $before = $state['products'][$id]['stock'];
    if ($before + $delta < 0 || $before + $delta > 100000000) throw new DomainException('Tồn kho vượt giới hạn cho phép.');
    $state['products'][$id]['stock'] += $delta;
    $state['products'][$id]['version']++;
    $state['inventory'][] = ['time'=>date(DATE_ATOM),'product_id'=>$id,'delta'=>$delta,'after'=>$state['products'][$id]['stock'],'reason'=>$reason];
}
function place_order(array &$state, array $cart, array $customer, string $nonce, string $signature): array {
    foreach ($state['orders'] as $existing) if (hash_equals($existing['nonce'], $nonce)) return $existing;
    $clientHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'cli');
    $recent = 0;
    foreach ($state['orders'] as $existing) {
        if (($existing['client_hash'] ?? '') === $clientHash && time() - strtotime($existing['created_at']) < 600) $recent++;
    }
    if ($recent >= 5) throw new DomainException('Bạn đã đặt nhiều đơn gần đây. Vui lòng chờ 10 phút hoặc liên hệ doanh nghiệp.');
    $quote = cart_quote($state, $cart, $customer['delivery']);
    if (!hash_equals(quote_signature($quote), $signature)) throw new DomainException('Giá, phí giao hàng hoặc giỏ hàng đã thay đổi. Hãy kiểm tra tổng tiền rồi đặt lại.');
    if ($customer['payment'] === 'cod' && !$state['settings']['cod_enabled']) throw new DomainException('COD hiện không khả dụng.');
    if ($customer['payment'] === 'bank' && !bank_ready($state['settings'])) throw new DomainException('Chuyển khoản chưa được cấu hình.');
    if (!in_array($customer['payment'], ['cod','bank'], true)) throw new DomainException('Phương thức thanh toán không hợp lệ.');
    $id = 'A' . date('ymd') . strtoupper(bin2hex(random_bytes(4)));
    $order = ['id'=>$id, 'token'=>bin2hex(random_bytes(24)), 'nonce'=>$nonce, 'created_at'=>date(DATE_ATOM), 'client_hash'=>$clientHash,
        'customer'=>$customer, 'quote'=>$quote, 'status'=>'new', 'payment_status'=>'pending', 'version'=>1,
        'bank'=>$customer['payment'] === 'bank' ? array_intersect_key($state['settings'], array_flip(['bank_name','bank_account','bank_holder'])) : null,
        'history'=>[['time'=>date(DATE_ATOM),'note'=>'Đặt hàng, giữ tồn kho; chưa xác nhận nhận tiền.']]];
    foreach ($quote['lines'] as $line) stock_movement($state, $line['id'], -$line['quantity'], 'Giữ hàng cho đơn ' . $id);
    $state['orders'][$id] = $order;
    return $order;
}
function update_order(array &$state, string $id, int $version, string $status, string $payment, string $note, bool $returned = false): void {
    if (!isset($state['orders'][$id])) throw new DomainException('Không tìm thấy đơn hàng.');
    $order =& $state['orders'][$id];
    if ($order['version'] !== $version) throw new DomainException('Đơn đã thay đổi ở phiên khác. Tải lại trước khi sửa.');
    $allowed = ['new'=>['new','confirmed','cancelled'],'confirmed'=>['confirmed','shipping','cancelled'],'shipping'=>['shipping','completed','cancelled'],'completed'=>['completed'],'cancelled'=>['cancelled']];
    if (!in_array($status, $allowed[$order['status']], true)) throw new DomainException('Không thể chuyển sang trạng thái này.');
    $payments = ['pending'=>['pending','paid'],'paid'=>['paid','refunded'],'refunded'=>['refunded']];
    if (!in_array($payment, $payments[$order['payment_status']], true)) throw new DomainException('Trạng thái thanh toán không hợp lệ.');
    if ($payment === 'refunded' && $status !== 'cancelled') throw new DomainException('Chỉ ghi nhận hoàn tiền cho đơn đã hủy.');
    if ($order['status'] === 'cancelled' && $order['payment_status'] === 'pending' && $payment === 'paid') throw new DomainException('Không thu tiền cho đơn đã hủy chưa thanh toán.');
    if ($status === 'completed' && $payment !== 'paid') throw new DomainException('Hãy xác nhận đã thu tiền trước khi hoàn tất.');
    if ($status === 'cancelled' && $order['status'] === 'shipping' && !$returned) throw new DomainException('Đơn đang giao: chỉ hủy và hoàn kho sau khi xác nhận đã nhận đủ hàng trả lại.');
    if ($status === 'cancelled' && $order['status'] !== 'cancelled') foreach ($order['quote']['lines'] as $line) stock_movement($state, $line['id'], $line['quantity'], 'Hoàn kho do hủy đơn ' . $id);
    $order['status'] = $status; $order['payment_status'] = $payment; $order['version']++;
    $order['history'][] = ['time'=>date(DATE_ATOM),'note'=>order_statuses()[$status] . ' / ' . payment_statuses()[$payment] . ($note !== '' ? ' — ' . $note : '')];
}
function admin_required(): void {
    global $config;
    if (!admin_session_valid()) {
        unset($_SESSION['admin'], $_SESSION['admin_last']); header('Location: admin.php', true, 303); exit;
    }
    $_SESSION['admin_last'] = time();
}
function post_required(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Chỉ hỗ trợ POST.'); }
    if (!csrf_valid()) { http_response_code(403); exit('Phiên không hợp lệ. Vui lòng quay lại và tải lại trang.'); }
}
function flash(string $text, string $type = 'success'): void { $_SESSION['shop_flash'] = [$text,$type]; }
