<section class="section container catalog-page">
<p class="catalog-intro">Chọn nhóm sản phẩm trước, sau đó chọn kiểu theo loại trái trong nhóm đó.</p>
<nav class="category-buttons" aria-label="Danh mục sản phẩm">
<?php foreach ($categories as $key=>$item): ?>
<a class="category-button <?= $category===$key?'selected':'' ?>" href="products.php?category=<?= e($key) ?>" <?= $category===$key?'aria-current="page"':'' ?>><?= e($item['name']) ?></a>
<?php endforeach; ?>
</nav>
<?php if ($category !== ''): ?>
<div class="section-heading category-heading"><div><p class="eyebrow">DANH MỤC ĐANG XEM</p><h2><?= e($categories[$category]['name']) ?></h2></div><a class="text-link" href="products.php">Tất cả danh mục</a></div>
<?php else: ?><h2 class="all-products-title">Các sản phẩm hiện có</h2><?php endif; ?>
<form class="catalog-toolbar catalog-filter" method="get" action="products.php" id="catalog-filter">
<?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><label class="fruit-choice">Kiểu sử dụng / loại trái<select name="fruit" id="fruit-filter"><option value="">Tất cả kiểu trong danh mục</option><?php foreach ($availableFruits as $key=>$name): ?><option value="<?= e($key) ?>" <?= $fruit===$key?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?></select></label><?php else: ?><p class="muted">Muốn chọn loại trái? Mở một danh mục phía trên.</p><?php endif; ?>
<label class="search"><span>Tìm trong <?= $category!==''?e($categories[$category]['name']):'sản phẩm' ?></span><input type="search" id="search" name="q" value="<?= e($search) ?>" placeholder="Tên hoặc mã sản phẩm…" maxlength="80"></label><button class="button small secondary" type="submit">Áp dụng</button>
</form>
<p id="catalog-count" class="muted" role="status"><?= count($found) ?> kiểu sản phẩm</p>
<div class="product-grid" id="products">
  <?php foreach ($found as $product): ?>
    <article class="product-card" data-category="<?= e($product['category']) ?>" data-fruit="<?= e($product['fruit_type']) ?>" data-search="<?= e($product['name'] . ' ' . $product['code'] . ' ' . $product['fruit']) ?>">
      <div class="product-image <?= e($product['color']) ?>"><span class="product-tag"><?= e($product['label']) ?></span><img src="<?= e($product['image']) ?>" width="320" height="280" loading="lazy" alt="<?= e($product['name']) ?>"><?php if ($config['demo']): ?><span class="image-note">Hình minh họa</span><?php endif; ?></div>
      <div class="product-info"><p class="product-code"><?= e($product['code']) ?> <span><?= e($product['size']) ?></span></p><h3><?= e($product['name']) ?></h3><p><?= e($product['fruit']) ?></p><p class="price"><?= $product['price'] !== null ? number_format($product['price'], 0, ',', '.') . 'đ <small>/ ' . e(product_unit($product)) . ($config['demo'] ? ' · giá mẫu' : '') . '</small>' : 'Liên hệ <small>để nhận báo giá</small>' ?></p><a class="product-detail" href="product.php?id=<?= e($product['id']) ?>">Xem chi tiết sản phẩm <span>+</span></a></div>
      <?php if ($product['price'] !== null): ?><form class="product-info add-cart" action="cart.php" method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= e($product['id']) ?>"><p class="stock-caption"><?= $product['stock']>0?'Còn '.number_format($product['stock'],0,',','.').' '.e(product_unit($product)):'Tạm hết hàng' ?></p><div class="buy-row"><label>Số lượng<input name="quantity" type="number" value="<?= min(100, max(1, $product['stock'])) ?>" min="1" max="<?= max(1,$product['stock']) ?>" required aria-label="Số lượng <?= e($product['name']) ?>"></label><button class="button" type="submit" <?= $product['stock']<=0?'disabled':'' ?>>Thêm vào giỏ</button></div></form><?php endif; ?>
    </article>
  <?php endforeach; ?>
</div><p id="empty-products" class="empty" <?= $found?'hidden':'' ?>>Chưa có kiểu sản phẩm phù hợp. Chọn kiểu khác hoặc xóa từ khóa tìm kiếm.</p>
<?php if ($category !== ''): ?><a class="text-link catalog-reset" href="products.php?category=<?= e($category) ?>">Xóa bộ lọc trong danh mục này</a><?php endif; ?>
<?php if ($config['demo']): ?><p class="catalog-note">Giá, ảnh, quy cách và tồn kho đang là dữ liệu minh họa, cần doanh nghiệp xác nhận trước khi bán.</p><?php endif; ?>
</section>
<?php site_footer(); ?>
