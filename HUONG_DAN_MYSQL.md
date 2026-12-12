# MySQL và mật khẩu admin

## Máy hiện tại

Đã bật pdo_mysql cho PHP ở ổ D và khởi chạy dịch vụ MySQL chính thức bằng Docker:

- Host `127.0.0.1`, port `3307`, database `fruitwrap`, user ứng dụng `fruitwrap`.
- Mật khẩu database ngẫu nhiên được lưu riêng trong `.env` và `config.local.php`; không đưa các tệp này lên Git hoặc website.
- Các bảng và năm SKU mẫu đã được khởi tạo. Không có tài khoản admin mặc định hoặc đơn hàng khách thật.
- Dữ liệu MySQL được giữ trong Docker named volume `fruitwrap_mysql_data` của dự án.

Trong terminal VS Code mở tại Web_Project:

```powershell
docker compose up -d
php tools/admin.php
php -S 127.0.0.1:8080 -t public
```

Công cụ admin yêu cầu nhập và xác nhận mật khẩu riêng. Mật khẩu admin khác với mật khẩu kết nối MySQL đã được tạo ngẫu nhiên. Nếu đã có admin, công cụ không tự ghi đè; dùng `php tools/admin.php --reset` để đặt lại khi có quyền vận hành máy chủ.

Nếu website cũ đang chạy, dừng bằng Ctrl+C rồi khởi động lại để PHP nhận cấu hình extension mới. Dừng MySQL bằng `docker compose stop` khi không sử dụng; dữ liệu trong volume được giữ.

## Cài mới từ mã nguồn

1. Cài PHP 8.2+ và bật PDO MySQL. Dùng Docker Desktop hoặc MySQL 8.x có sẵn.
2. Nếu dùng Docker của dự án, chạy:

```powershell
php tools/configure-mysql.php
docker compose up -d --wait
php tools/database.php
php tools/admin.php
php -S 127.0.0.1:8080 -t public
```

`configure-mysql.php` tạo `.env` và cấu hình riêng; không ghi đè `.env` hoặc cấu hình MySQL đã có. `database.php` tạo bảng bằng `database/schema.sql`, sau đó khởi tạo dữ liệu trong transaction. Chạy lại không ghi đè cửa hàng đã khởi tạo.

Nếu PHP trên Windows chưa bật extension, mở php.ini trong thư mục chứa php.exe, cấu hình đường dẫn ext đúng và bật:

```ini
extension_dir="D:/duong-dan-thu-muc-php/ext"
extension=pdo_mysql
date.timezone="Asia/Ho_Chi_Minh"
```

Thay đường dẫn bằng thư mục thực tế, khởi động lại PHP và kiểm tra `php --ri pdo_mysql`. `tools/serve.ps1` cũng có thể tự nạp DLL PDO MySQL của bản PHP Windows nếu chưa bật trong ini.

## Dùng MySQL cài trực tiếp hoặc hosting

Tạo database bằng tài khoản được phép, ví dụ:

```sql
CREATE DATABASE fruitwrap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Tạo tài khoản riêng cho ứng dụng bằng công cụ quản trị MySQL của bạn, cấp quyền đọc/ghi trên database đó. Lần khởi tạo schema cần quyền tạo bảng, chỉ mục và khóa ngoại. Không dùng mật khẩu mẫu trong môi trường vận hành.

Điền trong `config.local.php` (giữ các trường thương hiệu đã có):

```php
<?php
return [
    'db_driver' => 'mysql',
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'fruitwrap',
    'db_user' => 'tai_khoan_ung_dung',
    'db_password' => 'MAT_KHAU_DATABASE_CUA_BAN',
];
```

Sau đó chạy `php tools/database.php` và `php tools/admin.php`. Nếu tài khoản có quyền tạo database, có thể dùng `php tools/database.php --create-database`. Công cụ không tự cấp tài khoản hay mở quyền truy cập mạng.

Các biến môi trường DB_DRIVER, DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD được ưu tiên hơn cấu hình tệp. MySQL lỗi sẽ trả lỗi dịch vụ; hệ thống không âm thầm ghi dữ liệu sang JSON.

## Chuyển từ JSON cũ

Sao lưu `storage`, ảnh và cấu hình riêng trước khi chuyển. Giữ đúng đường dẫn storage cũ, điền kết nối MySQL rồi chạy:

```powershell
php tools/database.php --import-json
```

Công cụ đọc shop.json và leads.jsonl cũ với khóa tệp, chuyển vào các bảng trong transaction, giữ các tệp nguồn. Nếu có mã băm admin cũ trong cấu hình và chưa có admin trong DB mới, công cụ chuyển mã băm đó sang bảng admins. Không chuyển hoặc lưu mật khẩu gốc.

Database đã khởi tạo sẽ không bị ghi đè. Nếu nhập thất bại, dữ liệu trong transaction được rollback; sửa lỗi rồi thử lại. Schema có thể đã được tạo nhưng chưa đánh dấu hoàn tất, vì DDL MySQL không nằm trong transaction dữ liệu.

SKU Bao trái cũ được chuyển thành Bao xốp và giữ ID, giá, tồn. SKU Thùng xốp/Túi ni lông cũ được ẩn nhưng giữ dữ liệu, không tự biến thành Thun. Quản trị viên có thể phân loại lại sau khi kiểm tra thực tế.

## Các bảng

| Bảng | Nội dung |
|---|---|
| products | SKU, danh mục, kiểu, đơn vị, giá, tồn, ảnh và phiên bản sửa |
| orders | Đơn, người nhận, tổng và giá lúc đặt, trạng thái và lịch sử xử lý |
| order_items | Dòng sản phẩm của đơn: mã, tên, giá, số lượng, đơn vị và thành tiền |
| inventory_movements | Nhập/xuất/giữ/hoàn kho và lý do |
| shop_settings | Biểu phí, COD và tài khoản chuyển khoản |
| leads | Yêu cầu tư vấn và thông tin đồng ý liên hệ |
| admins | Tài khoản admin và mã băm mật khẩu |
| admin_login_attempts | Giới hạn số lần đăng nhập theo dấu băm địa chỉ mạng |
| shop_meta | Phiên bản schema, trạng thái khởi tạo và hàng khóa điều phối transaction |

Đơn và thay đổi tồn kho được lưu trong cùng transaction InnoDB. Các trường customer/quote/history/bank dùng cột JSON để giữ ảnh chụp thông tin tại thời điểm đặt; sản phẩm và dòng hàng vẫn có bảng riêng để truy vấn. Ảnh tải lên vẫn nằm trong storage/images, không lưu ảnh nhị phân trong DB.

## Cách băm và kiểm tra mật khẩu

Tạo lần đầu:

```php
$hash = password_hash($password, PASSWORD_DEFAULT);
store_admin_hash($hash);
```

Lúc đăng nhập:

```php
$storedHash = admin_password_hash();
$valid = password_verify($passwordEntered, $storedHash);
```

Chuỗi lưu trong `admins.password_hash` chứa thuật toán, salt và dữ liệu băm. Không gọi password_hash lần nữa rồi so hai chuỗi, vì salt ngẫu nhiên làm các chuỗi có thể khác dù cùng mật khẩu. PHP cung cấp password_verify để kiểm tra đúng định dạng này. Xem [password_hash](https://www.php.net/manual/en/function.password-hash.php) và [password_verify](https://www.php.net/manual/en/function.password-verify.php).

Đổi mật khẩu cập nhật mã băm và làm phiên admin cũ mất hiệu lực. Đăng nhập dùng token CSRF, cookie phiên và giới hạn thử sai. Không có tài khoản admin mặc định được phát hành cùng mã nguồn.

## Kiểm thử MySQL thật

```powershell
python tests/mysql_integration.py --php php
```

Bộ kiểm tra dùng Docker service của dự án, tạo database `fruitwrap_test_<mã-ngẫu-nhiên>` riêng, cấp quyền tạm cho user ứng dụng, chạy thử và dọn database đó. Không đổi database fruitwrap đang sử dụng. Kiểm tra gồm mật khẩu băm, đăng nhập sai/đúng, reset phiên, form tư vấn, lưu đơn/dòng hàng, giữ/hoàn kho, rollback và hai tiến trình đặt số hàng cuối cùng.

Sao lưu dữ liệu MySQL bằng công cụ backup của MySQL/hosting, cùng ảnh và cấu hình riêng. Bản ZIP mã nguồn không chứa volume database, `.env`, config.local.php hoặc dữ liệu người mua.
