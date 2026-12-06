<?php
// Run only from CLI. Password is read from stdin, never from command arguments.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
fwrite(STDOUT, "Nhập mật khẩu quản trị (ít nhất 12 ký tự; terminal có thể hiển thị khi gõ): ");
$password = rtrim(fgets(STDIN) ?: '', "\r\n");
if (strlen($password) < 12) { fwrite(STDERR, "Mật khẩu phải có ít nhất 12 ký tự.\n"); exit(1); }
fwrite(STDOUT, "Mã băm để đặt vào admin_password_hash:\n" . password_hash($password, PASSWORD_DEFAULT) . "\n");
