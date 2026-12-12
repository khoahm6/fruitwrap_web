<?php
declare(strict_types=1);

function shop_seed(): array {
    $catalog = require __DIR__ . '/ProductSeed.php';
    $items = [];
    foreach ($catalog as $product) {
        $product += ['stock'=>10000, 'active'=>true, 'image'=>'assets/' . $product['id'] . '.svg', 'version'=>1];
        $items[$product['id']] = $product;
    }
    return ['products'=>$items, 'orders'=>[], 'inventory'=>[], 'settings'=>[
        'version'=>1, 'shipping_base'=>30000, 'shipping_step'=>10000, 'shipping_units'=>1000,
        'free_shipping_min'=>500000, 'pickup_enabled'=>true, 'cod_enabled'=>true,
        'bank_name'=>'', 'bank_account'=>'', 'bank_holder'=>'',
    ]];
}

// All order, stock and catalog mutations use one cross-process lock and one atomic file replacement.
function shop_store(?callable $change = null): mixed {
    global $config;
    if (uses_mysql()) return mysql_shop_store($change);
    $dir = $config['storage_dir'];
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Không tạo được thư mục dữ liệu.');
    $lock = fopen($dir . '/shop.lock', 'c+b');
    if (!$lock) throw new RuntimeException('Không mở được khóa dữ liệu.');
    $temp = null;
    try {
        if (!flock($lock, $change ? LOCK_EX : LOCK_SH)) throw new RuntimeException('Không khóa được dữ liệu.');
        $path = $dir . '/shop.json';
        $data = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : shop_seed();
        if (!is_array($data) || !isset($data['products'], $data['orders'], $data['settings'], $data['inventory'])) throw new RuntimeException('Dữ liệu cửa hàng không hợp lệ.');
        $data = upgrade_catalog($data);
        if (!$change) return $data;
        $result = $change($data);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        $temp = tempnam($dir, '.shop-');
        if ($temp === false) throw new RuntimeException('Không tạo được tệp tạm.');
        if (file_put_contents($temp, $json) !== strlen($json)) throw new RuntimeException('Không ghi được dữ liệu.');
        if (!rename($temp, $path)) throw new RuntimeException('Không hoàn tất lưu dữ liệu.');
        $temp = null;
        return $result;
    } finally {
        if ($temp && is_file($temp)) unlink($temp);
        flock($lock, LOCK_UN); fclose($lock);
    }
}

