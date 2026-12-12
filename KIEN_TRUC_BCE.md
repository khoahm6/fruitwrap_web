# Kiến trúc monolithic Boundary–Control–Entity

Website là **một ứng dụng PHP triển khai cùng một bộ mã nguồn**, dùng MySQL làm nơi lưu dữ liệu chính. Không tách microservice và không cần thêm framework hay tiến trình Node để chạy.

```mermaid
flowchart LR
  U[Trình duyệt] --> P[public/*.php]
  P --> C[Control: xử lý yêu cầu]
  C --> E[Entity: danh mục và lưu dữ liệu]
  E --> S[(MySQL)]
  C --> B[Boundary: giao diện]
  B --> U
```

## Các thành phần

| Thành phần | Thư mục | Trách nhiệm |
|---|---|---|
| Boundary — B | `app/Boundary/Pages` | Hiển thị trang chủ, danh mục, chi tiết, tư vấn, giỏ hàng và quản trị từ dữ liệu đã chuẩn bị |
| Boundary — B | `app/Boundary/Layouts` | Navbar, footer dùng chung; thanh chính giống nhau ở mọi trang, quản trị có thêm menu phụ |
| Control — C | `app/Control` | Đọc đầu vào, kiểm tra quyền/CSRF, điều phối xử lý, trả lỗi/chuyển trang và gọi giao diện |
| Control — C | `ShopService.php`, `CatalogService.php` | Quy tắc giỏ hàng, tính tiền, giữ/hoàn kho, trạng thái đơn; lọc danh mục và kiểu sản phẩm |
| Entity — E | `app/Entity` | Định nghĩa danh mục, dữ liệu mẫu, chuyển cấu trúc cũ; đọc/ghi cửa hàng và yêu cầu tư vấn |
| Điểm vào HTTP | `public/*.php` | Nạp bootstrap và Control tương ứng; không chứa giao diện hay nghiệp vụ |

Tên tệp trang và URL vẫn giữ riêng như `products.php`, `product.php`, `cart.php`. Kiến trúc này dùng các mô-đun PHP phân vai B–C–E; không yêu cầu mỗi mô-đun phải là một lớp OOP.

## Ví dụ một luồng

1. Người dùng mở `products.php?category=foam-wrap&fruit=mango`.
2. `public/products.php` nạp `app/bootstrap.php` rồi `app/Control/products.php`.
3. Control gọi `catalog_request()` trong `CatalogService.php`, nhận danh mục Bao xốp và các SKU cho xoài.
4. Entity cung cấp danh mục và dữ liệu cửa hàng đã chuẩn hóa. Dữ liệu cũ được đọc dưới cấu trúc mới, chưa tự ghi lại chỉ vì mở trang.
5. Control truyền biến cho `app/Boundary/Pages/products.php`; giao diện dùng cùng header/footer với các trang khác.
6. Thêm vào giỏ gửi SKU cụ thể tới `public/cart.php`; Control không nhận giá do người mua tự gửi mà đọc giá từ dữ liệu cửa hàng.

Khi đặt đơn, Control phối hợp nghiệp vụ với `shop_store()` tại Entity: lưu đơn và cập nhật tồn trong cùng một khóa và một lần ghi thay thế tệp. Cơ chế chống đơn trùng và chống bán vượt tồn được giữ lại.

## Danh mục và kiểu sản phẩm

Hai danh mục chính:

- `foam-wrap`: Bao xốp.
- `rubber-band`: Thun.

Hai danh mục hiển thị bằng nút chữ đơn giản, không có ảnh trên nút. Ảnh của SKU vẫn được giữ trong danh sách và trang chi tiết.

Mỗi SKU lưu thêm `fruit_type`: `mango`, `guava`, `plum`, `other`; và `unit`: túi, thùng, cái hoặc gói. Danh mục là loại hàng, còn loại trái là kiểu bên trong danh mục. Tên, quy cách, giá và tồn kho thuộc từng SKU, không dùng chung tùy tiện khi đổi kiểu.

Trang danh mục có dropdown lọc kiểu. Trang chi tiết có dropdown chuyển sang SKU khác **trong cùng danh mục**; chọn kiểu mới sẽ đổi URL, ảnh, giá và tồn tương ứng. Biểu mẫu GET và nút Áp dụng/Xem kiểu vẫn dùng được khi JavaScript tắt; khi có JavaScript, dropdown tự gửi biểu mẫu.

Nhóm đang xem được thể hiện bằng tab danh mục và nhãn `aria-current`; nhóm menu Sản phẩm vẫn được đánh dấu khi xem chi tiết. Giỏ hàng, thanh toán và biên nhận cùng thuộc mục Giỏ hàng. Menu quản trị là hàng phụ, không thay đổi menu chính.

## Chuyển dữ liệu cũ

`upgrade_catalog()` trong `app/Entity/Catalog.php` chuyển các category cũ `guava`, `mango`, `plum`, `custom` thành `foam-wrap`, đưa giá trị trái sang `fruit_type` và bổ sung đơn vị cũ là túi. Mã hàng, giá, tồn, phiên bản chỉnh sửa, đơn cũ và sổ kho được giữ nguyên. Lần ghi hợp lệ tiếp theo mới lưu schema mới bằng cơ chế ghi nguyên tử.

Không tự chèn hàng mẫu mới vào cửa hàng đã có dữ liệu. Nếu dữ liệu cũ chỉ có bao trái, hai danh mục còn lại vẫn hiện và có thể chưa có sản phẩm; thêm hàng thực tế qua quản trị. Cửa hàng hoàn toàn mới có năm SKU mẫu gồm bao xốp và thun; giá và tồn là số liệu minh họa.

Sao lưu toàn bộ storage và cấu hình riêng trước khi nâng cấp bản đang vận hành. Không ghi đè storage bằng thư mục trống. Các đơn cũ chưa lưu `unit` tiếp tục được hiểu là túi theo phiên bản trước; đơn mới lưu đơn vị trong từng dòng hàng.

## Sửa mã ở đâu?

- Menu/navbar: `app/Boundary/Layouts/header.php`; footer: tệp `footer.php` cùng thư mục.
- Giao diện trang: `app/Boundary/Pages/<tên-trang>.php`.
- Nghiệp vụ trang: `app/Control/<tên-trang>.php`; quy tắc mua hàng: `ShopService.php`.
- Danh mục và chuyển dữ liệu: `app/Entity/Catalog.php`; mẫu cho cửa hàng mới: `ProductSeed.php`.
- Lưu dữ liệu: `ShopRepository.php`, `LeadRepository.php`.
- CSS/JavaScript: `public/assets`; cơ chế navbar cố định và tab danh mục ở `pages.css`.

Các tệp cũ `app/shop.php`, `app/site.php`, `app/products.php`, `app/views/*` là điểm nạp tương thích; phần triển khai đã nằm trong các tầng B–C–E. Muốn sửa form đăng nhập, ví dụ thêm nút con mắt, sửa `app/Boundary/Pages/admin.php` thay vì tệp điểm vào `public/admin.php`.

## Kiểm tra

```powershell
python tests/smoke.py --php php
python tests/commerce.py --php php
python tests/catalog_migration.py --php php
```

Các kiểm thử dùng PHP thật, dữ liệu và mật khẩu tạm. Có kiểm tra navbar đồng nhất, lọc nhóm/kiểu, đơn vị thùng, đơn hàng/tồn kho, chuyển dữ liệu cũ và cấu trúc điểm vào HTTP. Kiểm thử trình duyệt xác nhận navbar đứng ở đỉnh khi cuộn và bố cục ở chiều rộng 390px/1280px.

Phí giao hiện vẫn là biểu phí theo tổng số **đơn vị sản phẩm**, không dựa trên cân nặng hay thể tích. Thùng và túi khác đơn vị nhưng cùng được đếm để tính quy tắc phí mẫu; doanh nghiệp cần chốt biểu phí phù hợp trước khi bán thật. Chưa tích hợp API vận chuyển hoặc cổng thanh toán.

## MySQL và xác thực admin (bản cập nhật)

Entity/Database.php quản lý PDO và transaction; schema ở database/schema.sql. ShopRepository chuyển sang adapter MySQL theo cấu hình. MySqlLeadRepository lưu tư vấn; AdminRepository lưu/đọc mã băm và giới hạn đăng nhập trong database. Không tự chuyển về JSON nếu MySQL lỗi. JSON chỉ dùng để nhập dữ liệu cũ và kiểm thử tương thích.

Mật khẩu lần đầu do chủ website nhập bằng tools/admin.php; password_hash tạo chuỗi lưu trong admins.password_hash, đăng nhập dùng password_verify. tools/admin.php --reset đặt lại mật khẩu và vô hiệu phiên cũ. Xem HUONG_DAN_MYSQL.md.

Thùng xốp/túi ni lông cũ được giữ nhưng ẩn; không tự chuyển sai sang Thun. Có thể phân loại lại trong quản trị. Các SKU Bao trái cũ chuyển sang Bao xốp. Mỗi lần lưu đơn/tồn dùng transaction MySQL và khóa hàng shop_meta; cơ chế khóa tệp chỉ còn cho chế độ JSON cũ.
