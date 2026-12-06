# Website PHP — Doanh Nghiệp A

Website giới thiệu **bọc xốp lưới đóng gói trái cây**, với sản phẩm cho ổi, xoài, mận. PHP thuần, CSS và JavaScript, không cần Composer, Node, MySQL hoặc framework để chạy. Yêu cầu PHP 8.2 trở lên có session và JSON.

## 1. Chạy bằng VS Code trên Windows

1. Mở VS Code → **File → Open Folder** → chọn thư mục `fruitwrap-php` (thư mục chứa README này).
2. Nếu chưa có PHP: tải bản Windows từ [trang PHP chính thức](https://www.php.net/downloads.php). Giải nén vào thư mục riêng, ví dụ `C:\php`, thêm thư mục vào PATH rồi mở lại terminal VS Code. Có thể dùng PHP có sẵn trong XAMPP.
3. Chọn **Terminal → New Terminal**, kiểm tra:

```powershell
php -v
php -S 127.0.0.1:8000 -t public
```

4. Truy cập **http://127.0.0.1:8000**. Giữ terminal chạy; dừng bằng `Ctrl+C`. Có thể dùng **Terminal → Run Task → Chạy website PHP**.

Nếu dùng XAMPP và chưa thêm PATH:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t public
```

Máy thực hiện dự án này đã có PHP portable để kiểm thử tại thư mục `tmp/php-fruitwrap-runtime` bên cạnh thư mục dự án. Từ terminal mở tại `fruitwrap-php`, có thể chạy ngay:

```powershell
& '..\tmp\php-fruitwrap-runtime\php.exe' -S 127.0.0.1:8000 -t public
```

PHP tích hợp server chỉ dành cho phát triển. Không dùng extension Live Server để chạy PHP: extension đó phục vụ tệp tĩnh và không xử lý PHP.

## 2. Chức năng có sẵn

- Giao diện tiếng Việt thích ứng desktop, tablet, điện thoại; menu di động và liên kết bỏ qua điều hướng.
- Danh mục sản phẩm; lọc loại trái; tìm kiếm không phân biệt dấu; cửa sổ xem chi tiết và chọn sản phẩm vào form.
- Form kiểm tra dữ liệu ở server, token CSRF, ô chống bot, đồng ý liên hệ và giới hạn một yêu cầu mỗi IP trong 60 giây.
- Lưu yêu cầu vào `storage/leads.jsonl` có khóa tệp, nằm ngoài thư mục công khai.
- Trang quản trị có mật khẩu băm, giới hạn đăng nhập sai, hết phiên sau 30 phút không hoạt động; tìm yêu cầu và xuất CSV UTF-8 để mở bằng Excel.
- Nút Zalo mở `zalo.me` với số hợp lệ. Không tự động nhắn tin, không có Zalo OA API.
- Trang chính sách riêng tư mẫu, tiêu đề SEO, mô tả, favicon và hình minh họa SVG trong dự án, không lệ thuộc nguồn ảnh bên ngoài.

## 3. Cập nhật doanh nghiệp, Zalo và nội dung

Trong terminal, tạo cấu hình riêng:

```powershell
Copy-Item config.local.example.php config.local.php
```

Mở `config.local.php`, đổi tên doanh nghiệp, số điện thoại, email, địa chỉ và `zalo_phone`. Số Zalo chấp nhận dạng `0xxxxxxxxx` hoặc `84xxxxxxxxx`; phải là số di động Việt Nam thực tế có tài khoản Zalo. **`123456789` là số mẫu không hợp lệ**, nên nút hiện thông báo và đưa khách đến form, không giả vờ kết nối thành công. Cần kiểm tra trên điện thoại sau khi thay số.

Sửa danh mục trong `app/products.php`: tên, mã, loại, chiều dài, mô tả, giá (đồng/túi). Giá hiện tại: ổi 180đ, xoài 250đ, mận 120đ; tất cả là **giá giả định**, không phải báo giá thật. Chiều dài cũng là quy cách mẫu, không phải đường kính trái. Ảnh là hình vẽ minh họa xốp lưới quanh trái, cần thay ảnh chụp sản phẩm khi có.

Sửa văn bản giới thiệu và FAQ trong `public/index.php`, hình trong `public/assets`. Hiện website có chủ ý ghi nhãn mẫu trong nhiều vị trí. Khi đã xác nhận nội dung thực tế, sửa các nhãn và mô tả mẫu tương ứng rồi đặt `demo => false`; riêng cờ này không tự xóa mọi nhãn trong danh mục/FAQ. Xem lại `public/privacy.php` và công bố quy trình lưu/xóa dữ liệu thực tế.

## 4. Kích hoạt trang quản trị

Từ terminal, tạo mã băm cho mật khẩu riêng (ít nhất 12 ký tự):

```powershell
php tools/password.php
```

Nhập mật khẩu khi công cụ hỏi. Terminal có thể hiển thị ký tự lúc gõ; không đưa mật khẩu vào dòng lệnh hoặc gửi cho người khác. Sao chép **mã băm** được in ra vào trường `admin_password_hash` trong `config.local.php`, đặt trong dấu nháy đơn. Không đặt mật khẩu thô vào cấu hình. Truy cập **http://127.0.0.1:8000/admin.php** và đăng nhập bằng mật khẩu đã chọn.

Không có mật khẩu mặc định. Trang quản trị bị khóa cho đến khi được cấu hình. Mỗi địa chỉ mạng được thử tối đa 5 lần sai trong 15 phút. Khách cùng chung mạng cũng chịu cùng giới hạn. Sau khi tạo mã băm, đóng/xóa lịch sử terminal nếu cần.

Form chỉ lưu tại website. Người quản trị cần chủ động kiểm tra danh sách. Xuất CSV theo bộ lọc hiện tại; trường có ký tự công thức được vô hiệu hóa khi xuất để giảm nguy cơ công thức Excel. Không có quản lý đơn hàng, thanh toán, tồn kho hoặc gửi email/Zalo tự động.

## 5. Cấu trúc

```text
fruitwrap-php/
  app/                 Hàm dùng chung và danh mục
  public/              Document root: chỉ thư mục này được công khai
    assets/            CSS, JavaScript, hình SVG
    index.php          Trang giới thiệu
    consult.php        Nhận form (POST)
    admin.php          Quản trị và xuất CSV
    privacy.php        Chính sách mẫu
  storage/             Yêu cầu tư vấn và trạng thái giới hạn đăng nhập
  tools/               Tạo mã băm; tạo lại hình SVG (Python, tùy chọn)
  tests/               Kiểm thử HTTP với dữ liệu tạm
  config.php           Cấu hình mặc định
  config.local.php     Cấu hình riêng, tự tạo và không đưa lên Git
  CAU_HOI_KHACH_HANG.txt  Bộ câu hỏi để chốt nhu cầu
```

## 6. Kiểm tra

Kiểm tra cú pháp PHP và JavaScript nếu máy có Node:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
node --check public/assets/app.js
```

Chạy kiểm thử luồng HTTP, CSRF, dữ liệu không hợp lệ, lưu form, đăng nhập, xuất CSV, giới hạn gửi và bảo vệ dữ liệu. Cần Python 3; công cụ dùng thư mục tạm, tự khởi động/dừng PHP, không ghi dữ liệu thử vào storage thật:

```powershell
python tests/smoke.py --php php
```

Hoặc truyền đường dẫn đầy đủ đến `php.exe` qua `--php`.

## 7. Đưa lên hosting PHP

1. Chọn hosting PHP còn được hỗ trợ và HTTPS; upload dự án.
2. Cấu hình **DocumentRoot trỏ đến `fruitwrap-php/public`**, giữ `app`, `storage`, cấu hình, `tools`, `tests` bên ngoài web root. Không upload cả dự án vào thư mục công khai rồi trông chờ `.htaccess` bảo vệ: máy chủ khác nhau có thể không đọc tệp đó.
3. Nếu hosting chỉ có `public_html`, đặt các tệp bên trong `public` vào `public_html`; đặt `app`, `storage`, `config.php`, `config.local.php` cạnh `public_html` để giữ quan hệ một cấp thư mục. Không công khai các thư mục khác.
4. Cho tài khoản PHP quyền đọc cấu hình và đọc/ghi `storage`; không cấp quyền công khai rộng hơn cần thiết. `storage` phải tồn tại để giới hạn đăng nhập hoạt động.
5. Thiết lập mật khẩu, thông tin doanh nghiệp và nội dung thật; dùng HTTPS, tắt `display_errors` và bật log lỗi ở máy chủ. Bảo vệ cả bản sao lưu và tệp cấu hình.
6. Thử gửi form, kiểm tra trong quản trị, thử CSV và Zalo trên điện thoại. Chốt chính sách dữ liệu trước khi tiếp nhận khách thật.

Nên đặt tại gốc tên miền. Khi đặt trong thư mục con, thử lại đường dẫn và cấu hình máy chủ. Tránh phục vụ các tệp `.php` như văn bản tĩnh.

Dữ liệu JSONL phù hợp website giới thiệu quy mô nhỏ. Khi tăng lưu lượng, có nhiều nhân viên hoặc cần sửa trạng thái/đơn hàng, nên chuyển sang cơ sở dữ liệu và phân quyền. Sao lưu `storage/leads.jsonl` an toàn; việc xóa thông tin hiện thực hiện bởi người vận hành khi website tạm dừng nhận form, chưa có nút xóa trong quản trị.

## 8. Xử lý lỗi thường gặp

- `php is not recognized`: thêm PHP vào PATH, mở terminal mới hoặc dùng đường dẫn đầy đủ đến `php.exe`.
- Không mở được cổng 8000: đổi sang `php -S 127.0.0.1:8080 -t public` và mở cổng 8080.
- Form không lưu: kiểm tra quyền ghi `storage`, log PHP và dung lượng máy chủ.
- Không đăng nhập được: xác nhận đã đặt mã băm, không phải mật khẩu thô; chờ hết 15 phút nếu bị giới hạn. Kiểm tra quyền ghi storage.
- Zalo không mở: thay số mẫu bằng số di động thật có tài khoản Zalo, thử trực tiếp trên thiết bị có Zalo.

Chưa triển khai lên Internet, chưa có thông tin doanh nghiệp hay đơn hàng thật. Xem `CAU_HOI_KHACH_HANG.txt` trước khi chốt phiên bản vận hành.
