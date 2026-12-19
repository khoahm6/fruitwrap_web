# Website Bao xốp & Thun — PHP monolithic B–C–E + MySQL

Ứng dụng có hai danh mục **Bao xốp** và **Thun** dưới dạng nút đơn giản, không có hình trên nút danh mục. Loại trái là kiểu bên trong Bao xốp. Sản phẩm cụ thể vẫn có ảnh, giá, quy cách và tồn kho riêng.

Đã có giỏ hàng, đặt hàng, COD/chuyển khoản thủ công, phí giao hàng, quản trị sản phẩm/ảnh, đơn hàng, tồn kho, yêu cầu tư vấn và tài khoản admin lưu bằng mã băm.

## Chạy trên máy hiện tại

Bản nâng cấp nằm trong **Web_Project**. PHP đã bật pdo_mysql. MySQL chạy bằng Docker tại `127.0.0.1:3307`; database `fruitwrap` đã có các bảng và dữ liệu sản phẩm mẫu. Mật khẩu admin chưa được đặt, để chủ website tự chọn.

Mở thư mục Web_Project trong VS Code. Nếu Docker đã dừng, mở Docker Desktop rồi chạy:

```powershell
docker compose up -d
```

Tạo mật khẩu admin lần đầu trong terminal:

```powershell
php tools/admin.php
```

Nhập mật khẩu riêng hai lần (12–72 byte). Công cụ chỉ lưu **mã băm**, không in hoặc lưu mật khẩu gốc. Terminal có thể hiển thị ký tự khi gõ. Sau đó chạy:

```powershell
php -S 127.0.0.1:8080 -t public
```

Mở **http://127.0.0.1:8080/** và **http://127.0.0.1:8080/admin.php**. Dừng server cũ bằng Ctrl+C trước nếu cổng đang được dùng. Chọn Terminal → Run Task → Chạy website PHP cũng được.

Nếu PHP trên máy khác chưa bật pdo_mysql, có thể chạy `./tools/serve.ps1` hoặc bật extension trong php.ini theo HUONG_DAN_MYSQL.md. Live Server không xử lý PHP. Server PHP tích hợp dùng cho phát triển cục bộ.

## Cài bản ZIP trên máy mới

Cần PHP 8.2+ với PDO MySQL và MySQL 8.x. Quy trình Docker cục bộ:

```powershell
php tools/configure-mysql.php
docker compose up -d --wait
php tools/database.php
php tools/admin.php
php -S 127.0.0.1:8080 -t public
```

configure-mysql.php tạo mật khẩu database ngẫu nhiên trong `.env` và `config.local.php`, không ghi đè cấu hình MySQL đã có. Đợi MySQL sẵn sàng rồi khởi tạo bảng. Nếu kết nối lỗi ngay sau khi khởi động, chờ Docker báo healthy rồi chạy lại database.php. Nếu có dữ liệu JSON cũ, công cụ yêu cầu sao lưu và dùng `php tools/database.php --import-json`.

Bản ZIP không chứa `.env`, `config.local.php`, mật khẩu hoặc dữ liệu khách hàng. Tệp schema tại `database/schema.sql`. Xem **HUONG_DAN_MYSQL.md** nếu sử dụng MySQL cài trực tiếp hoặc trên hosting.

## Các trang và chức năng

| Trang | URL |
|---|---|
| Trang chủ | `/` hoặc `/index.php` |
| Bao xốp và Thun | `/products.php` |
| Một danh mục | `/products.php?category=foam-wrap` hoặc `rubber-band` |
| Chi tiết / đổi kiểu sản phẩm | `/product.php?id=...` |
| Giới thiệu, hướng dẫn, giải đáp | `/about.php`, `/guide.php`, `/faq.php` |
| Tư vấn / Zalo | `/contact.php` |
| Giỏ / thanh toán | `/cart.php`, `/checkout.php` |
| Biên nhận trong phiên đặt hàng | `/order.php?token=...` |
| Đăng nhập, yêu cầu tư vấn và CSV | `/admin.php` |
| Thêm/sửa/ẩn sản phẩm, giá, ảnh, sổ kho | `/admin-products.php` |
| Xử lý đơn, trạng thái tiền, lịch sử, CSV | `/admin-orders.php` |
| Biểu phí và tài khoản chuyển khoản | `/admin-settings.php` |
| Chính sách mẫu | `/sales-policy.php`, `/privacy.php` |

Navbar chính giống nhau và giữ ở đầu khi cuộn trên mọi trang; quản trị có thêm hàng menu phụ. Mỗi trang có điểm vào PHP riêng, giao diện dùng chung.

## Mật khẩu admin

`php tools/admin.php` chỉ tạo mật khẩu khi chưa có admin. Mật khẩu được băm bằng `password_hash(..., PASSWORD_DEFAULT)` và lưu nguyên chuỗi vào `admins.password_hash` (255 ký tự). Đăng nhập dùng `password_verify()`; không băm lại bằng salt mới rồi so chuỗi, không dùng MD5/SHA-256 để lưu mật khẩu.

Đổi mật khẩu khi có quyền truy cập terminal máy chủ:

```powershell
php tools/admin.php --reset
```

Cần nhập và xác nhận mật khẩu mới. Phiên admin cũ mất hiệu lực sau khi đặt lại. Không có mật khẩu mặc định. Đăng nhập sai 5 lần trong 15 phút bị giới hạn theo địa chỉ mạng. Phiên hết sau 30 phút không hoạt động. Giới hạn đăng nhập được lưu trong MySQL.

`tools/password.php` chỉ là công cụ tương thích cũ để in mã băm cho chế độ JSON; với MySQL dùng tools/admin.php, không cần dán mã băm vào cấu hình. Chưa có gửi email khôi phục tự động.

## Danh mục, sản phẩm và dữ liệu cũ

- Danh mục hiện tại: `foam-wrap` = Bao xốp; `rubber-band` = Thun. Kiểu xoài/ổi/mận/dùng chung nằm bên trong nhóm sản phẩm.
- Khi thêm sản phẩm, chọn nhóm, kiểu và đơn vị bán (túi/thùng/cái/gói). Giá và tồn thuộc từng SKU. Để giá trống nếu chỉ nhận báo giá; giá 0 là miễn phí.
- Ảnh JPG/PNG/WebP tối đa 5 MB và 4096 × 4096 pixel, không nhận SVG tải lên. Tăng upload_max_filesize/post_max_size trong php.ini nếu máy chủ giới hạn thấp hơn. Ảnh lưu ngoài public, phục vụ qua image.php.
- Điều chỉnh kho theo chênh lệch và lý do; đơn mới giữ kho, hủy hoàn kho một lần. Đơn đang giao chỉ hoàn kho khi đã xác nhận nhận đủ hàng trả lại.
- Các SKU cũ trong nhóm Bao trái được chuyển sang Bao xốp và giữ mã, giá, tồn. Thùng xốp/túi ni lông cũ bị ẩn khỏi cửa hàng, vẫn giữ trong quản trị và lịch sử, không tự chuyển thành Thun. Có thể phân loại lại khi doanh nghiệp xác nhận.
- Cửa hàng mới có năm SKU mẫu: ổi, xoài, mận, bao theo quy cách và thun. Quy cách, giá và tồn là dữ liệu minh họa.

## Đơn hàng, giao và thanh toán

Luồng đơn: Mới đặt → Đã xác nhận → Đang giao → Hoàn tất. Hủy trước hoàn tất theo điều kiện giao/nhận lại hàng. Không mở lại đơn hủy. Đơn hoàn tất cần đã thu tiền. Đơn hủy đã thu tiền cần doanh nghiệp xử lý hoàn thực tế rồi ghi nhận đã hoàn.

Sản phẩm, giá và đơn vị của đơn lưu theo lúc đặt, không đổi theo giá danh mục hiện tại. Gửi lại cùng POST không tạo đơn thứ hai. Giá/phí thay đổi trong khi người mua đang điền form buộc kiểm tra tổng mới trước khi đặt lại.

COD bật sẵn. Chuyển khoản chỉ hiện khi đủ ngân hàng, số tài khoản và chủ tài khoản. Doanh nghiệp đối soát tiền thủ công; chọn chuyển khoản không đồng nghĩa đã trả. Website không tự chuyển/hoàn tiền và chưa tích hợp cổng thanh toán.

Phí giao mẫu: 30.000đ cho 1.000 đơn vị sản phẩm đầu, thêm 10.000đ mỗi nhóm tiếp theo; miễn phí khi tiền hàng từ 500.000đ; nhận tại kho không phí nếu bật. Đây là biểu phí cửa hàng theo số đơn vị, chưa theo cân nặng/thể tích hoặc API hãng vận chuyển. Thay biểu phí và chính sách thực tế trước khi bán.

## Dữ liệu và kiến trúc

MySQL lưu các bảng products, orders, order_items, inventory_movements, shop_settings, leads, admins, admin_login_attempts và shop_meta. Mỗi lần lưu đơn/tồn nằm trong transaction InnoDB với khóa ở hàng điều phối để tránh bán vượt tồn. SQL dùng prepared statements. JSON chỉ còn cho đọc/chuyển dữ liệu cũ và kiểm thử tương thích, không tự dùng khi MySQL lỗi.

- `public/*.php`: điểm vào HTTP.
- `app/Boundary/Pages`, `Layouts`: HTML/giao diện và navbar/footer.
- `app/Control`: xử lý yêu cầu, giỏ, đặt đơn và nghiệp vụ.
- `app/Entity`: dữ liệu, PDO MySQL, repository và tài khoản.
- `database/schema.sql`: cấu trúc database.
- `storage/images`: ảnh tải lên, ngoài web root.

Xem KIEN_TRUC_BCE.md. Muốn chỉnh HTML đăng nhập, sửa `app/Boundary/Pages/admin.php`; muốn sửa xử lý đăng nhập, xem `app/Control/admin.php` và `app/Entity/AdminRepository.php`.

## Trước khi vận hành thật

Thay tên doanh nghiệp, số Zalo mẫu 123456789, ảnh, quy cách, giá, tồn kho và chính sách bằng dữ liệu đã duyệt. Cấu hình trong config.local.php và các trang Boundary. Tắt demo sau khi cập nhật nội dung mẫu; cờ này không tự viết lại giới thiệu/FAQ.

Hosting phải có PHP/PDO MySQL, HTTPS và DocumentRoot chỉ trỏ vào public; app, database, tools, storage và cấu hình không được công khai. Sao lưu MySQL, ảnh và cấu hình riêng. Docker dùng named volume để giữ dữ liệu; `docker compose stop` dừng dịch vụ và giữ dữ liệu. Thư mục storage không còn là toàn bộ dữ liệu cửa hàng.

## Kiểm tra

```powershell
python tests/smoke.py --php php
python tests/commerce.py --php php
python tests/catalog_migration.py --php php
python tests/mysql_integration.py --php php
```

Ba bộ đầu tự chọn JSON và thư mục tạm để kiểm tra tương thích/nghiệp vụ. Bộ MySQL dùng dịch vụ Docker của dự án, tạo database thử riêng có tên ngẫu nhiên, kiểm tra mật khẩu băm, xác thực, đơn, tồn, transaction và reset phiên rồi dọn database thử. Không chạy kiểm thử phá dữ liệu trên database vận hành.

Website chưa được đưa lên Internet. Xem KET_QUA_KIEM_TRA.txt và CAU_HOI_KHACH_HANG.txt để chốt nội dung/thương mại thực tế.

Yêu cầu mật khẩu admin mới: giữ giới hạn 12–72 byte, bắt buộc có chữ, số 0–9 và ít nhất một ký tự đặc biệt như !, @, #. Khoảng trắng không được tính là ký tự đặc biệt. Quy tắc áp dụng khi tạo hoặc đặt lại mật khẩu; đăng nhập vẫn dùng password_verify với mã băm hiện có.

Mật khẩu mới còn bắt buộc có ít nhất một chữ viết hoa (hỗ trợ chữ hoa tiếng Việt); không bắt buộc thêm chữ thường.

## Thông báo quản trị

Sau khi đăng nhập, thanh quản trị hiển thị huy hiệu đỏ ở Tư vấn và Đơn hàng, cập nhật mỗi 15 giây khi tab đang hiển thị. Có yêu cầu tư vấn hoặc đơn hàng mới sẽ hiện thông báo và liên kết đến mục tương ứng.

- Tư vấn: đếm yêu cầu chưa đọc; mở trang tư vấn đánh dấu đã đọc những yêu cầu đang hiển thị. Tìm kiếm chỉ đánh dấu các kết quả hiển thị; xuất CSV không đánh dấu đã đọc.
- Đơn hàng: đếm đơn chưa mở chi tiết; mở danh sách hoặc xuất CSV không xóa dấu chưa đọc.
- Sản phẩm & kho không có huy hiệu và không thay đổi trạng thái đã đọc.
- Hai nhóm được đánh dấu độc lập. Trạng thái lưu cho tài khoản admin chung trong MySQL, giữ qua tải lại trang và đăng nhập lại. Số lớn hơn 99 hiển thị 99+.
- Lần đầu bật chức năng, đơn/yêu cầu cũ chưa có dấu đã đọc cũng được tính. “Chưa đọc” độc lập với trạng thái xử lý/thanh toán.
- Nâng cấp database của bản cũ bằng `php tools/database.php --schema-only`. Lệnh chỉ bổ sung bảng còn thiếu, không nạp lại dữ liệu mẫu hoặc đổi mật khẩu. Bản D:/fruitwrap_web đã được nâng cấp.


## Mã hóa yêu cầu tư vấn

Bật extension=sodium trong php.ini và khởi động lại PHP. Khi cài mới, sau khi tạo bảng MySQL, chạy `php tools/encrypt-leads.php --init` trước khi nhận hoặc nhập yêu cầu. Nếu cần nhập JSON cũ vào MySQL trống, chạy `php tools/database.php --schema-only`, sau đó tạo khóa rồi nhập dữ liệu. Bản D:/fruitwrap_web đã khởi tạo khóa. Chạy `php tools/encrypt-leads.php` để kiểm tra và chuyển các dòng MySQL cũ còn ở dạng rõ.

Giữ tệp storage/lead-v1.key ngoài public và Git. Sao lưu khóa riêng ở nơi bảo mật. Khi chuyển máy hoặc khôi phục MySQL, cần khôi phục đúng khóa cũ trước khi chạy web. Không tạo lại hoặc đổi khóa tùy ý. Lệnh kiểm tra không chuyển đổi bản sao lưu JSON cũ. Các bản sao cũ và CSV có thể chứa dữ liệu rõ.

Ứng dụng dùng Sodium XChaCha20-Poly1305, gắn mã yêu cầu vào dữ liệu xác thực. Bảng leads lưu họ tên, điện thoại, sản phẩm, số lượng và nội dung trong cột message có tiền tố enc:v1:. Các cột name, phone, product, quantity để trống. Mã yêu cầu, thời gian, cờ đồng ý và mã băm IP được giữ để vận hành. Dùng HTTPS khi triển khai để bảo vệ đường truyền.
