<?php
 admin_required();
$error = ''; $id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_required(); $id = field('id');
    try {
        $version = positive_int(field('version')); $status = field('status'); $payment = field('payment_status'); $note = field('note'); $returned = field('stock_return_confirm') === '1';
        if (text_length($note)>1000) throw new DomainException('Ghi chú tối đa 1.000 ký tự.');
        $current = $shopState['orders'][$id] ?? null;
        if ($current && $current['payment_status']!==$payment && field('payment_confirm')!=='1') throw new DomainException('Tích xác nhận đã đối soát giao dịch khi đổi trạng thái thanh toán.');
        shop_store(function (&$state) use ($id,$version,$status,$payment,$note,$returned) { update_order($state,$id,$version,$status,$payment,$note,$returned); });
        flash('Đã cập nhật đơn hàng. Trạng thái tiền chỉ là ghi nhận thủ công, không phát sinh giao dịch ngân hàng.'); header('Location: admin-orders.php?id='.rawurlencode($id),true,303); exit;
    } catch (DomainException $exception) { $error=$exception->getMessage(); }
      catch (Throwable $exception) { error_log($exception->getMessage()); $error='Không cập nhật được đơn hàng.'; }
}
$orders = array_reverse($shopState['orders'],true);
$query = is_string($_GET['q'] ?? null) ? trim(substr($_GET['q'],0,240)) : '';
$filter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
if ($query!=='' || $filter!=='') $orders = array_filter($orders,fn($row)=>($filter===''||$row['status']===$filter)&&($query===''||stripos($row['id'].' '.$row['customer']['name'].' '.$row['customer']['phone'],$query)!==false));
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="don-hang.csv"');
    $out = fopen('php://output','wb'); fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['Mã đơn','Ngày đặt','Khách hàng','Điện thoại','Địa chỉ','Sản phẩm / số lượng','Tiền hàng','Phí giao','Tổng','Trạng thái','Thanh toán'],',','"','');
    foreach ($orders as $row) {
        $cells=[$row['id'],$row['created_at'],$row['customer']['name'],$row['customer']['phone'],$row['customer']['address'],implode('; ',array_map(fn($line)=>$line['code'].' x '.$line['quantity'],$row['quote']['lines'])),$row['quote']['subtotal'],$row['quote']['shipping'],$row['quote']['total'],order_statuses()[$row['status']],payment_statuses()[$row['payment_status']]];
        $cells=array_map(fn($cell)=>preg_match('/^\s*[=+@\-]/u',(string)$cell)?"'".$cell:(string)$cell,$cells); fputcsv($out,$cells,',','"','');
    } fclose($out); exit;
}
$order = $id!=='' ? ($shopState['orders'][$id] ?? null) : null;
if ($id!=='' && !$order) http_response_code(404);
if ($order && $_SERVER['REQUEST_METHOD'] === 'GET') admin_notifications_mark_read('orders', [$id]);
$unreadOrderIds = admin_notifications($shopState)['orders'];
shop_header($order?'Đơn hàng '.$order['id']:'Quản lý đơn hàng',true);

require dirname(__DIR__) . '/Boundary/Pages/admin-orders.php';
