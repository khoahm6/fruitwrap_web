<?php
require dirname(__DIR__) . '/app/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
$error = ''; $configured = $config['admin_password_hash'] !== '';
// Server-side expiry; renewing the cookie does not extend an idle admin session.
if (isset($_SESSION['admin_last']) && time() - $_SESSION['admin_last'] > 1800) unset($_SESSION['admin'], $_SESSION['admin_last']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { http_response_code(403); $error = 'Phiên không hợp lệ. Hãy tải lại trang.'; }
    elseif (field('action') === 'logout') { unset($_SESSION['admin'], $_SESSION['admin_last']); session_regenerate_id(true); header('Location: admin.php', true, 303); exit; }
    elseif ($configured) {
        // Persistent per-client throttle prevents fresh cookies from bypassing limits.
        $rateFile = $config['storage_dir'] . '/login-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json';
        $rateHandle = @fopen($rateFile, 'c+b');
        if (!$rateHandle || !flock($rateHandle, LOCK_EX)) { $error = 'Chưa thể đăng nhập: kiểm tra quyền ghi thư mục storage.'; }
        else {
            try {
                $rate = json_decode(stream_get_contents($rateHandle), true) ?: ['start'=>time(), 'attempts'=>0];
                if (time() - $rate['start'] > 900) $rate = ['start'=>time(), 'attempts'=>0];
                if ($rate['attempts'] >= 5) { http_response_code(429); $error = 'Đã thử đăng nhập nhiều lần. Vui lòng thử lại sau 15 phút.'; }
                elseif (password_verify(field('password'), $config['admin_password_hash'])) {
                    session_regenerate_id(true); $_SESSION['admin'] = true; $_SESSION['admin_last'] = time();
                    $rate = ['start'=>time(), 'attempts'=>0];
                } else { $rate['attempts']++; $error = 'Mật khẩu không đúng.'; }
                rewind($rateHandle); ftruncate($rateHandle, 0); fwrite($rateHandle, json_encode($rate)); fflush($rateHandle);
            } finally { flock($rateHandle, LOCK_UN); fclose($rateHandle); }
            if (isset($_SESSION['admin'])) { header('Location: admin.php', true, 303); exit; }
        }
    }
}
$loggedIn = $configured && ($_SESSION['admin'] ?? false);
if ($loggedIn) $_SESSION['admin_last'] = time();
$leads = [];
if ($loggedIn) { try { $leads = read_leads(); } catch (Throwable $exception) { $error = 'Không đọc được dữ liệu. Kiểm tra quyền truy cập storage.'; } }
$query = is_string($_GET['q'] ?? null) ? trim(substr($_GET['q'], 0, 240)) : '';
if ($query !== '') $leads = array_values(array_filter($leads, fn($row) => stripos($row['name'].' '.$row['phone'].' '.$row['product'].' '.$row['message'], $query) !== false));
$names = array_column($products, 'name', 'id'); $names['unsure'] = 'Cần tư vấn thêm';
if ($loggedIn && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="yeu-cau-tu-van.csv"');
    $out = fopen('php://output', 'wb'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Thời gian','Họ tên','Điện thoại','Sản phẩm','Số lượng','Nội dung'], ',', '"', '');
    foreach ($leads as $row) {
        $cells = [$row['created_at'],$row['name'],$row['phone'],$names[$row['product']] ?? $row['product'],$row['quantity'],$row['message']];
        $cells = array_map(fn($cell) => preg_match('/^[\s]*[=+@\-]/u', (string)$cell) ? "'".$cell : (string)$cell, $cells);
        fputcsv($out, $cells, ',', '"', '');
    } fclose($out); exit;
}
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Quản trị tư vấn | <?= e($config['brand']) ?></title><link rel="stylesheet" href="assets/style.css"><link rel="icon" href="assets/favicon.svg"></head><body class="admin-page"><main class="admin-shell">
<?php if (!$loggedIn): ?><div class="login-box"><a class="back-link" href="./">Về website</a><p class="eyebrow"><?= e($config['brand']) ?></p><h1>Quản trị tư vấn</h1><?php if (!$configured): ?><div class="notice error">Trang quản trị chưa được kích hoạt. Tạo mật khẩu bằng <code>php tools/password.php</code> rồi đặt mã băm vào <code>config.local.php</code> theo README.</div><?php else: ?><?php if ($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><label>Mật khẩu quản trị<input type="password" name="password" autocomplete="current-password" required maxlength="512"></label><button class="button submit" type="submit">Đăng nhập</button></form><?php endif; ?></div>
<?php else: ?><div class="admin-heading"><div><p class="eyebrow"><?= e($config['brand']) ?></p><h1>Yêu cầu tư vấn</h1></div><div class="admin-actions"><a href="./">Xem website</a><a class="button small" href="?export=csv&amp;q=<?= rawurlencode($query) ?>">Xuất CSV</a><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="logout"><button class="button small" type="submit">Đăng xuất</button></form></div></div><?php if ($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?><form method="get" class="admin-search"><label>Tìm theo tên, điện thoại, mã sản phẩm hoặc nội dung<input name="q" value="<?= e($query) ?>" placeholder="Tìm yêu cầu…" maxlength="240"></label><button class="button small" type="submit">Tìm kiếm</button><a href="admin.php">Xóa lọc</a></form><p class="admin-total"><?= count($leads) ?> yêu cầu<?= $query !== '' ? ' khớp tìm kiếm' : '' ?> · Mới nhất trước · Giờ Việt Nam</p><div class="table-wrap"><table><thead><tr><th>Thời gian</th><th>Khách hàng</th><th>Sản phẩm</th><th>Số lượng</th><th>Nhu cầu</th></tr></thead><tbody><?php foreach ($leads as $row): ?><tr><td><?= e(date('d/m/Y H:i', $row['timestamp'])) ?></td><td><strong><?= e($row['name']) ?></strong><br><?= e($row['phone']) ?></td><td><?= e($names[$row['product']] ?? $row['product']) ?></td><td><?= e($row['quantity'] ?: 'Chưa xác định') ?></td><td class="message-cell"><?= nl2br(e($row['message'])) ?></td></tr><?php endforeach; ?><?php if (!$leads): ?><tr><td colspan="5">Chưa có yêu cầu phù hợp.</td></tr><?php endif; ?></tbody></table></div><p class="muted">Dữ liệu được lưu trong thư mục storage ngoài thư mục public. Chỉ xuất và chia sẻ với người phụ trách tư vấn.</p><?php endif; ?>
</main></body></html>
