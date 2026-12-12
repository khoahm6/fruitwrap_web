<?php
// Run only from CLI. Password is read from stdin, never from command arguments.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/Control/PasswordPolicy.php';
fwrite(STDOUT, "Nhập mật khẩu quản trị (12–72 byte, có chữ viết hoa, số và ký tự đặc biệt; terminal có thể hiển thị khi gõ): ");
$password = rtrim(fgets(STDIN) ?: '', "\r\n");
try { $hash=hash_admin_password($password); }
catch (DomainException $error) { fwrite(STDERR,$error->getMessage()."\n"); exit(1); }
fwrite(STDOUT, "Mã băm để đặt vào admin_password_hash:\n" . $hash . "\n");
