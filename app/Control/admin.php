<?php

header('X-Robots-Tag: noindex, nofollow');
$error = ''; $configured = admin_configured();
if (!admin_session_valid()) unset($_SESSION['admin'], $_SESSION['admin_last'], $_SESSION['admin_fingerprint']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { http_response_code(403); $error = 'Phiên không hợp lệ. Hãy tải lại trang.'; }
    elseif (field('action') === 'logout') {
        unset($_SESSION['admin'], $_SESSION['admin_last'], $_SESSION['admin_fingerprint']);
        session_regenerate_id(true); header('Location: admin.php', true, 303); exit;
    } elseif ($configured) {
        try {
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $verifiedHash = admin_attempt_login($password);
            if ($verifiedHash !== null) {
                session_regenerate_id(true); $_SESSION['admin'] = true; $_SESSION['admin_last'] = time();
                $_SESSION['admin_fingerprint'] = hash('sha256', $verifiedHash);
                header('Location: admin.php', true, 303); exit;
            }
            $error = 'Mật khẩu không đúng.';
        } catch (DomainException $exception) { http_response_code(429); $error=$exception->getMessage(); }
          catch (Throwable $exception) { error_log($exception->getMessage()); $error='Không thể đăng nhập lúc này. Kiểm tra kết nối dữ liệu.'; }
    }
}
$loggedIn = admin_session_valid();
if ($loggedIn) $_SESSION['admin_last'] = time();
$leads = [];
if ($loggedIn) { try { $leads = read_leads(); } catch (Throwable $exception) { $error = 'Không đọc được yêu cầu. Kiểm tra khóa mã hóa và kết nối dữ liệu.'; } }
$query = is_string($_GET['q'] ?? null) ? trim(substr($_GET['q'], 0, 240)) : '';
if ($query !== '') $leads = array_values(array_filter($leads, fn($row) => stripos($row['name'].' '.$row['phone'].' '.$row['product'].' '.$row['message'], $query) !== false));
$names = array_column($products, 'name', 'id'); $names['unsure'] = 'Cần tư vấn thêm';
if ($loggedIn && !$error && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="yeu-cau-tu-van.csv"');
    $out = fopen('php://output', 'wb'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Thời gian','Họ tên','Điện thoại','Sản phẩm','Số lượng','Nội dung'], ',', '"', '');
    foreach ($leads as $row) {
        $cells = [$row['created_at'],$row['name'],$row['phone'],$names[$row['product']] ?? $row['product'],$row['quantity'],$row['message']];
        $cells = array_map(fn($cell) => preg_match('/^[\s]*[=+@\-]/u', (string)$cell) ? "'".$cell : (string)$cell, $cells);
        fputcsv($out, $cells, ',', '"', '');
    } fclose($out); exit;
}

$unreadLeadIds = $loggedIn ? admin_notifications($shopState)['leads'] : [];
if ($loggedIn && $_SERVER['REQUEST_METHOD'] === 'GET') admin_notifications_mark_read('leads', array_column($leads, 'id'));

require dirname(__DIR__) . '/Boundary/Pages/admin.php';
