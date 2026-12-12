<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$config=require dirname(__DIR__).'/config.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
require dirname(__DIR__).'/app/shop.php';
try {
    $reset=in_array('--reset',$argv,true);
    if (admin_configured() && !$reset) throw new DomainException('Admin đã có mật khẩu. Dùng --reset nếu muốn đặt lại.');
    fwrite(STDOUT,"Nhập mật khẩu admin mới (12–72 byte, có chữ viết hoa, số và ký tự đặc biệt; terminal có thể hiển thị khi gõ): ");
    $password=rtrim(fgets(STDIN)?:'',"\r\n");
    fwrite(STDOUT,"Nhập lại mật khẩu: "); $confirm=rtrim(fgets(STDIN)?:'',"\r\n");
    validate_admin_password($password);
    if (!hash_equals($password,$confirm)) throw new DomainException('Hai lần nhập không trùng nhau.');
    store_admin_hash(hash_admin_password($password),$reset);
    unset($password,$confirm);
    fwrite(STDOUT,"Đã lưu mã băm cho admin. Không lưu mật khẩu gốc. Đăng nhập tại /admin.php.\n");
} catch (Throwable $error) { fwrite(STDERR,$error->getMessage()."\n"); exit(1); }
