<?php
require dirname(__DIR__) . '/app/bootstrap.php';
// PHP's development server can fall back to index.php for missing paths.
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if (!in_array($requestPath, [$basePath . '/', $basePath . '/index.php'], true)) {
    http_response_code(404); exit('Không tìm thấy trang.');
}
$errors = $_SESSION['errors'] ?? []; $old = $_SESSION['old'] ?? []; $success = $_SESSION['success'] ?? false;
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['success']);
$zalo = zalo_url($config);
function old(string $key, string $fallback = ''): string { global $old; return e($old[$key] ?? $fallback); }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($config['brand']) ?> | Bọc xốp trái cây & tư vấn đóng gói</title>
  <meta name="description" content="Khám phá bọc xốp lưới cho ổi, xoài, mận. Tìm quy cách phù hợp và gửi yêu cầu tư vấn đóng gói trái cây đến <?= e($config['brand']) ?>.">
  <meta name="theme-color" content="#174b35">
  <meta property="og:title" content="<?= e($config['brand']) ?> — Nâng niu từng trái ngon">
  <meta property="og:description" content="Bọc xốp lưới trái cây. Tư vấn quy cách cho nhà vườn, cửa hàng và đơn vị phân phối.">
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="assets/style.css"><script src="assets/app.js" defer></script>
</head>
<body>
<a class="skip" href="#noi-dung">Đến nội dung chính</a>
<div class="topbar"><div class="container"><span>Giải pháp đóng gói cho từng mùa trái ngon</span><span><?= $config['demo'] ? 'Website mẫu · Giá và hình ảnh minh họa' : 'Tư vấn quy cách theo nhu cầu' ?></span></div></div>
<header class="header">
  <div class="container nav-wrap">
    <a class="brand" href="./" aria-label="<?= e($config['brand']) ?> — Trang chủ"><img src="assets/favicon.svg" width="42" height="42" alt=""><span><?= e($config['brand']) ?><small>BỌC XỐP TRÁI CÂY</small></span></a>
    <button class="menu-toggle" aria-expanded="false" aria-controls="navigation" type="button">Menu <span>☰</span></button>
    <nav id="navigation" aria-label="Điều hướng chính"><a href="#san-pham">Sản phẩm</a><a href="#ve-chung-toi">Về chúng tôi</a><a href="#huong-dan">Cách chọn xốp</a><a href="#giai-dap">Giải đáp</a></nav>
    <a class="button small nav-cta" href="#tu-van">Nhận tư vấn</a>
  </div>
</header>
<main id="noi-dung">
<section class="hero"><div class="container hero-grid">
  <div class="hero-copy"><p class="eyebrow"><span class="leaf-mark">❧</span> TỪ NHÀ VƯỜN ĐẾN TAY NGƯỜI NHẬN</p>
    <h1>Nâng niu<br>từng <em>trái ngon.</em></h1>
    <p class="hero-description">Một lớp bọc nhỏ, thêm sự chăm chút. Khám phá bọc xốp lưới cho ổi, xoài, mận và chọn cách đóng gói phù hợp với trái cây của bạn.</p>
    <div class="actions"><a class="button" href="#san-pham">Khám phá sản phẩm</a><a class="text-link" href="#tu-van">Tư vấn chọn quy cách</a></div>
    <div class="hero-note"><span class="mini-icon">✓</span><span>Dành cho nhà vườn, cửa hàng trái cây<br>và đơn vị đóng gói, phân phối.</span></div>
  </div>
  <figure class="hero-visual"><div class="visual-label"><span>CHĂM CHÚT TỪ LỚP BỌC</span><strong>Trái ngon.<br>Gói trọn.</strong></div><img src="assets/hero.svg" width="680" height="650" alt="Minh họa quả ổi, xoài và mận trong lớp xốp lưới trắng"><figcaption><span class="caption-icon">✳</span> BỌC XỐP LƯỚI <span>Nhẹ nhàng ôm trái</span></figcaption></figure>
</div></section>
<div class="benefit-strip"><div class="container"><span><b>✳</b> Quy cách theo loại trái</span><span><b>◇</b> Chọn mẫu trước khi đặt</span><span><b>▤</b> Báo giá theo số lượng</span><span><b>☏</b> Trao đổi trực tiếp qua Zalo</span></div></div>
<section class="section container" id="san-pham">
  <div class="section-heading"><div><p class="eyebrow">DANH MỤC SẢN PHẨM</p><h2>Đúng lớp bọc.<br>Vừa từng loại trái.</h2></div><p>Từ trái nhỏ đến trái dài, tìm mẫu xốp phù hợp với nhu cầu đóng gói của bạn.</p></div>
  <div class="catalog-toolbar"><div class="filters" role="group" aria-label="Lọc theo loại trái"><button class="filter active" data-filter="all" aria-pressed="true">Tất cả</button><button class="filter" data-filter="guava" aria-pressed="false">Cho ổi</button><button class="filter" data-filter="mango" aria-pressed="false">Cho xoài</button><button class="filter" data-filter="plum" aria-pressed="false">Cho mận</button><button class="filter" data-filter="custom" aria-pressed="false">Theo yêu cầu</button></div><label class="search"><span>Tìm sản phẩm</span><input type="search" id="search" placeholder="Tên hoặc mã sản phẩm…" maxlength="80"></label></div>
  <div class="product-grid" id="products">
  <?php foreach ($products as $product): ?>
    <article class="product-card" data-category="<?= e($product['category']) ?>" data-search="<?= e($product['name'] . ' ' . $product['code'] . ' ' . $product['fruit']) ?>">
      <div class="product-image <?= e($product['color']) ?>"><span class="product-tag"><?= e($product['label']) ?></span><img src="assets/<?= e($product['id']) ?>.svg" width="320" height="280" loading="lazy" alt="Minh họa <?= e($product['name']) ?>"><span class="image-note">Hình minh họa</span></div>
      <div class="product-info"><p class="product-code"><?= e($product['code']) ?> <span>Dài <?= e($product['size']) ?></span></p><h3><?= e($product['name']) ?></h3><p><?= e($product['fruit']) ?></p><p class="price"><?= $product['price'] !== null ? number_format($product['price'], 0, ',', '.') . 'đ <small>/ túi · giá mẫu</small>' : 'Liên hệ <small>để nhận báo giá</small>' ?></p><button class="product-detail" type="button" data-product="<?= e($product['id']) ?>">Xem chi tiết & tư vấn <span>+</span></button></div>
      <template id="detail-<?= e($product['id']) ?>"><p><?= e($product['description']) ?></p><dl><dt>Mã sản phẩm</dt><dd><?= e($product['code']) ?></dd><dt>Chiều dài mẫu</dt><dd><?= e($product['size']) ?></dd><dt>Giá tham khảo mẫu</dt><dd><?= $product['price'] !== null ? number_format($product['price'], 0, ',', '.') . 'đ / túi' : 'Báo giá theo yêu cầu' ?></dd></dl><p class="muted">Quy cách và giá đang dùng để minh họa website, chưa phải báo giá thương mại. Cần xác nhận kích thước trái, độ dày xốp và số lượng.</p></template>
    </article>
  <?php endforeach; ?>
  </div><p id="empty-products" class="empty" hidden>Chưa có sản phẩm phù hợp. Thử từ khóa khác hoặc chọn “Tất cả”.</p><p class="catalog-note">Thông tin kích thước và giá là dữ liệu mẫu. Liên hệ để xác nhận quy cách, đơn vị đóng gói và báo giá thực tế.</p>
</section>
<section class="about-section" id="ve-chung-toi"><div class="container about-grid"><div class="about-art"><span class="eyebrow">GÓI GHÉM SỰ CHĂM CHÚT</span><img src="assets/packing.svg" width="560" height="430" loading="lazy" alt="Minh họa trái cây có lớp bọc xốp được xếp trong hộp"><span class="art-caption">Mỗi trái cây xứng đáng được nâng niu.</span></div><div class="about-copy"><p class="eyebrow">VỀ <?= e($config['brand']) ?></p><h2>Đồng hành từ<br>khâu đóng gói.</h2><p><?= e($config['brand']) ?> hướng đến việc giúp nhà vườn và cửa hàng chọn bọc xốp phù hợp với từng loại trái, số lượng và cách vận chuyển.</p><p>Chúng tôi bắt đầu từ nhu cầu thực tế: trái lớn bao nhiêu, đóng vào loại hộp nào và cần bao nhiêu túi. Những thông tin nhỏ giúp việc trao đổi và chọn mẫu rõ ràng hơn.</p><ul class="check-list"><li>Tư vấn dựa trên kích thước trái</li><li>Trao đổi quy cách và số lượng trước khi báo giá</li><li>Ưu tiên thử mẫu trước khi đặt số lượng lớn</li></ul><a class="text-link" href="#tu-van">Chia sẻ nhu cầu của bạn</a></div></div></section>
<section class="section container" id="huong-dan"><div class="section-heading"><div><p class="eyebrow">CHỌN XỐP DỄ HƠN</p><h2>Bắt đầu từ trái cây của bạn.</h2></div><p>Chuẩn bị ba thông tin để cuộc trao đổi tư vấn nhanh và sát nhu cầu hơn.</p></div><div class="steps"><article><span class="step-icon">◉</span><h3>Loại trái & kích thước</h3><p>Cho biết loại ổi, xoài hoặc mận. Đo chiều dài, đường kính hoặc gửi ảnh trái kèm thước đo qua Zalo.</p></article><article><span class="step-icon">▤</span><h3>Cách đóng gói</h3><p>Bạn dùng khay, hộp quà hay thùng vận chuyển? Chia sẻ cách xếp trái và hành trình giao hàng dự kiến.</p></article><article><span class="step-icon">✳</span><h3>Số lượng & thời gian</h3><p>Ước tính số túi, thời điểm cần hàng và nơi nhận để doanh nghiệp xác nhận mẫu, báo giá và lịch giao.</p></article></div></section>
<section class="consult-section" id="tu-van"><div class="container consult-grid"><div><p class="eyebrow light">CÙNG CHỌN LỚP BỌC PHÙ HỢP</p><h2>Bạn lo trái ngon.<br>Chuyện lớp bọc,<br> cùng A trao đổi.</h2><p>Để lại nhu cầu, doanh nghiệp sẽ xem thông tin và liên hệ tư vấn. Bạn cũng có thể trò chuyện trực tiếp qua Zalo.</p><a class="button button-light zalo-link" href="<?= e($zalo ?: '#lien-he') ?>" <?= $zalo ? 'target="_blank" rel="noopener noreferrer"' : 'data-unconfigured="true"' ?>><span class="zalo-icon">Z</span> Tư vấn qua Zalo</a><p class="contact-caption"><?= e($config['phone']) ?><?= !$zalo ? ' · số mẫu, chưa kết nối Zalo' : '' ?></p><div class="consult-note">Thông tin của bạn chỉ được dùng để tiếp nhận và trao đổi về yêu cầu tư vấn.</div></div>
  <form class="consult-form" action="consult.php" method="post">
    <h3>Nhận tư vấn & báo giá</h3><p>Chia sẻ một chút về nhu cầu của bạn.</p>
    <?php if ($success): ?><div class="notice success" role="status"><strong>Đã lưu yêu cầu của bạn.</strong><br>Doanh nghiệp có thể xem thông tin trong trang quản trị. Không có tin nhắn Zalo tự động.</div><?php endif; ?>
    <?php if ($errors): ?><div class="notice error" role="alert"><strong>Vui lòng kiểm tra lại:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><div class="honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="form-row"><label>Họ và tên <span>*</span><input name="name" autocomplete="name" placeholder="Tên của bạn" required minlength="2" maxlength="80" value="<?= old('name') ?>"></label><label>Số điện thoại <span>*</span><input name="phone" type="tel" autocomplete="tel" placeholder="Số điện thoại liên hệ" required maxlength="20" value="<?= old('phone') ?>"></label></div>
    <div class="form-row"><label>Sản phẩm quan tâm <span>*</span><select name="product" id="product-select" required><option value="unsure">Tôi cần tư vấn thêm</option><?php foreach ($products as $product): ?><option value="<?= e($product['id']) ?>" <?= ($old['product'] ?? '') === $product['id'] ? 'selected' : '' ?>><?= e($product['name']) ?></option><?php endforeach; ?></select></label><label>Số lượng dự kiến (túi)<input name="quantity" type="number" min="1" max="10000000" placeholder="Ví dụ: 1000" value="<?= old('quantity') ?>"></label></div>
    <label>Nhu cầu của bạn<textarea name="message" rows="3" maxlength="2000" placeholder="Loại trái, kích thước, nơi nhận hàng, thời gian cần…"><?= old('message') ?></textarea></label>
    <label class="consent"><input type="checkbox" name="consent" value="1" required <?= ($old['consent'] ?? '') === '1' ? 'checked' : '' ?>><span>Tôi đồng ý cho <?= e($config['brand']) ?> sử dụng thông tin để liên hệ tư vấn theo <a href="privacy.php">chính sách riêng tư</a>.</span></label>
    <button class="button submit" type="submit">Gửi yêu cầu tư vấn</button><p class="required-note">* Thông tin bắt buộc. Yêu cầu được lưu trên website.</p>
  </form>
</div></section>
<section class="section container faq-grid" id="giai-dap"><div><p class="eyebrow">BẠN CÓ THỂ ĐANG THẮC MẮC</p><h2>Hỏi một chút,<br>chọn dễ hơn.</h2><p>Chưa thấy câu trả lời phù hợp?<br><a class="text-link" href="#tu-van">Gửi câu hỏi cho chúng tôi</a></p></div><div class="faq-list">
  <details><summary>Làm sao chọn kích thước bọc xốp phù hợp?</summary><p>Đo chiều dài và đường kính lớn nhất của trái. Gửi thông tin cùng loại trái và cách đóng gói để được tư vấn. Nên thử mẫu trước khi đặt số lượng lớn vì mức co giãn khác nhau theo quy cách.</p></details>
  <details><summary>Giá trên website đã phải giá bán chính thức chưa?</summary><p>Chưa. Giá hiện tại là dữ liệu minh họa để trình bày website. Giá thực tế cần doanh nghiệp xác nhận theo quy cách, số lượng, thuế và phí vận chuyển.</p></details>
  <details><summary>Có thể đặt theo màu hoặc quy cách riêng không?</summary><p>Bạn có thể gửi yêu cầu về kích thước, màu sắc, độ dày và số lượng. Doanh nghiệp cần xác nhận khả năng cung ứng, mức đặt tối thiểu và thời gian chuẩn bị trước khi nhận đơn.</p></details>
  <details><summary>Bọc xốp có thay thế hộp hoặc thùng vận chuyển không?</summary><p>Bọc xốp là một lớp đệm quanh trái, cần kết hợp cách xếp, khay, hộp hoặc thùng phù hợp. Hiệu quả bảo vệ phụ thuộc sản phẩm thực tế và điều kiện vận chuyển.</p></details>
  <details><summary>Gửi form có tự động nhắn qua Zalo không?</summary><p>Form lưu yêu cầu vào hệ thống website để doanh nghiệp xem. Nút Zalo mở trang liên hệ khi đã cấu hình số hợp lệ; bạn chủ động gửi tin nhắn trong Zalo.</p></details>
</div></section>
</main>
<footer id="lien-he"><div class="container footer-grid"><div><a class="brand footer-brand" href="./"><img src="assets/favicon.svg" width="42" height="42" alt=""><span><?= e($config['brand']) ?><small>BỌC XỐP TRÁI CÂY</small></span></a><p><?= e($config['tagline']) ?>.</p><p class="footer-description">Giải pháp bọc xốp cho khâu đóng gói<br>và phân phối trái cây.</p></div><div><h3>Khám phá</h3><a href="#san-pham">Sản phẩm bọc xốp</a><a href="#huong-dan">Hướng dẫn chọn quy cách</a><a href="#giai-dap">Câu hỏi thường gặp</a></div><div><h3>Liên hệ tư vấn</h3><p><?= e($config['phone'] ?: 'Chưa cập nhật số điện thoại') ?></p><?php if ($zalo): ?><a href="<?= e($zalo) ?>" target="_blank" rel="noopener noreferrer">Trò chuyện trên Zalo</a><?php else: ?><p>Số liên hệ mẫu · Chưa kết nối Zalo</p><?php endif; ?><?php if ($config['email']): ?><a href="mailto:<?= e($config['email']) ?>"><?= e($config['email']) ?></a><?php endif; ?><p><?= e($config['address'] ?: 'Địa chỉ: Đang cập nhật') ?></p></div></div><div class="container footer-bottom"><span>© <?= date('Y') ?> <?= e($config['brand']) ?><?= $config['demo'] ? ' · Bản mẫu giới thiệu' : '' ?></span><a href="privacy.php">Chính sách riêng tư</a></div></footer>
<a class="floating-zalo zalo-link" aria-label="Liên hệ tư vấn qua Zalo" href="<?= e($zalo ?: '#lien-he') ?>" <?= $zalo ? 'target="_blank" rel="noopener noreferrer"' : 'data-unconfigured="true"' ?>><span>Z</span><b>Chat Zalo</b></a>
<dialog id="product-dialog" aria-labelledby="dialog-title"><div class="dialog-top"><p class="eyebrow">THÔNG TIN SẢN PHẨM</p><button type="button" class="close-dialog" aria-label="Đóng chi tiết">×</button></div><h2 id="dialog-title"></h2><div id="dialog-content"></div><button type="button" class="button" id="choose-product">Tư vấn sản phẩm này</button></dialog>
<div class="toast" id="toast" role="status" hidden>Số Zalo <?= e($config['zalo_phone']) ?> chưa được cấu hình hợp lệ. Vui lòng dùng form tư vấn bên dưới.</div>
</body></html>
