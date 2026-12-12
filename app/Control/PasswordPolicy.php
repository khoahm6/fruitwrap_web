<?php
declare(strict_types=1);

function validate_admin_password(string $password): void {
    if (strlen($password)<12 || strlen($password)>72) {
        throw new DomainException('Mật khẩu cần từ 12 đến 72 byte.');
    }
    if (preg_match('//u',$password)!==1 || preg_match('/\p{C}/u',$password)) {
        throw new DomainException('Mật khẩu chứa ký tự không hợp lệ.');
    }
    if (!preg_match('/\p{Lu}/u',$password)) {
        throw new DomainException('Mật khẩu phải có ít nhất 1 chữ viết hoa.');
    }
    if (!preg_match('/\p{L}/u',$password) || !preg_match('/[0-9]/',$password) || !preg_match('/[\p{P}\p{S}]/u',$password)) {
        throw new DomainException('Mật khẩu phải có chữ, số và ít nhất 1 ký tự đặc biệt (ví dụ !, @, #). Khoảng trắng không tính là ký tự đặc biệt.');
    }
}

function hash_admin_password(string $password): string {
    validate_admin_password($password);
    return password_hash($password,PASSWORD_DEFAULT);
}
