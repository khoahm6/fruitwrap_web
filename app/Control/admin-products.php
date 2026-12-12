<?php

admin_required();
$error = ''; $uploaded = null;
$editId = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';
$new = isset($_GET['new']);
$draft = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_required();
    $editId = field('id'); $new = field('is_new') === '1';
    try {
        if (field('action') === 'stock') {
            $raw = field('delta');
            if (!preg_match('/^[+-]?\d{1,8}$/D', $raw) || (int)$raw === 0) throw new DomainException('Nhập mức điều chỉnh khác 0, ví dụ 1000 hoặc -20.');
            $reason = field('reason');
            if (text_length($reason) < 3 || text_length($reason) > 300) throw new DomainException('Lý do nhập/xuất kho cần từ 3 đến 300 ký tự.');
            $version = positive_int(field('version'));
            shop_store(function (&$state) use ($editId, $raw, $reason, $version) {
                if (!isset($state['products'][$editId]) || $state['products'][$editId]['version'] !== $version) throw new DomainException('Sản phẩm đã thay đổi. Tải lại trang trước khi điều chỉnh.');
                stock_movement($state, $editId, (int)$raw, $reason);
            });
            flash('Đã ghi nhận điều chỉnh tồn kho.');
        } elseif (field('action') === 'save') {
            $draft = [];
            foreach (['name','code','fruit','size','description','label','category','fruit_type','unit','color'] as $key) $draft[$key] = field($key);
            foreach (['name'=>120,'code'=>40,'fruit'=>120,'size'=>80,'description'=>2000,'label'=>50] as $key=>$max) {
                if (text_length($draft[$key]) < 1 || text_length($draft[$key]) > $max) throw new DomainException('Vui lòng điền đầy đủ trường ' . $key . ' (tối đa ' . $max . ' ký tự).');
            }
            if (!isset(product_categories()[$draft['category']]) || !isset(fruit_types()[$draft['fruit_type']]) || !in_array($draft['unit'], ['túi','thùng','cái','gói'], true) || !in_array($draft['color'], ['mint','sand','peach','lime'], true)) throw new DomainException('Loại sản phẩm hoặc màu hiển thị không hợp lệ.');
            $draft['price'] = field('price') === '' ? null : positive_int(field('price'), 0, 100000000);
            $draft['active'] = field('active') === '1';
            $version = $new ? 0 : positive_int(field('version'));
            $initialStock = $new ? positive_int(field('initial_stock'), 0, 100000000) : 0;
            $file = $_FILES['image'] ?? null;
            if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > 5*1024*1024) throw new DomainException('Ảnh tải lên không hợp lệ hoặc vượt 5 MB.');
                $imageInfo = @getimagesize($file['tmp_name']);
                $extensions = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp'];
                if (!$imageInfo || !isset($extensions[$imageInfo[2]]) || $imageInfo[0] > 4096 || $imageInfo[1] > 4096) throw new DomainException('Chỉ nhận ảnh JPG, PNG hoặc WebP, tối đa 4096 × 4096 pixel.');
                $imageDir = $config['storage_dir'] . '/images';
                if (!is_dir($imageDir) && !mkdir($imageDir, 0700, true)) throw new RuntimeException('Không tạo được nơi lưu ảnh.');
                $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$imageInfo[2]];
                $uploaded = $imageDir . '/' . $filename;
                if (!move_uploaded_file($file['tmp_name'], $uploaded)) throw new RuntimeException('Không lưu được ảnh.');
                $draft['image'] = 'image.php?file=' . $filename;
            }
            $editId = shop_store(function (&$state) use ($editId, $new, $draft, $version, $initialStock) {
                $id = $new ? 'p' . bin2hex(random_bytes(6)) : $editId;
                if (!$new && (!isset($state['products'][$id]) || $state['products'][$id]['version'] !== $version)) throw new DomainException('Sản phẩm đã thay đổi. Tải lại trang trước khi sửa.');
                foreach ($state['products'] as $other) if ($other['id'] !== $id && strcasecmp($other['code'], $draft['code']) === 0) throw new DomainException('Mã sản phẩm đã tồn tại.');
                $old = $new ? ['id'=>$id,'stock'=>0,'image'=>'assets/custom.svg','version'=>0] : $state['products'][$id];
                $state['products'][$id] = array_replace($old, $draft, ['id'=>$id,'version'=>$old['version']+1]);
                if ($new && $initialStock > 0) stock_movement($state, $id, $initialStock, 'Nhập tồn ban đầu khi tạo sản phẩm');
                return $id;
            });
            $uploaded = null; flash('Đã lưu sản phẩm. Giá mới chỉ áp dụng cho đơn đặt sau khi cập nhật.');
        } else throw new DomainException('Thao tác không hợp lệ.');
        header('Location: admin-products.php?edit=' . rawurlencode($editId), true, 303); exit;
    } catch (DomainException $exception) { $error = $exception->getMessage(); }
      catch (Throwable $exception) { error_log($exception->getMessage()); $error = 'Không lưu được thay đổi. Vui lòng kiểm tra dữ liệu và quyền ghi storage.'; }
    if ($uploaded && is_file($uploaded)) unlink($uploaded);
    if ($draft) unset($draft['image']);
}
$product = $new ? ['id'=>'','name'=>'','code'=>'','fruit'=>'','size'=>'','description'=>'','label'=>'Sản phẩm mới','category'=>'foam-wrap','fruit_type'=>'other','unit'=>'túi','color'=>'mint','price'=>null,'stock'=>0,'active'=>true,'image'=>'assets/custom.svg','version'=>0] : ($shopState['products'][$editId] ?? null);
if ($draft && $product) $product = array_replace($product, $draft);
shop_header('Sản phẩm & tồn kho', true);

require dirname(__DIR__) . '/Boundary/Pages/admin-products.php';
