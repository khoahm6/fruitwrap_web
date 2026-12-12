<?php
declare(strict_types=1);

function product_categories(): array {
    return [
        'foam-wrap'=>['name'=>'Bao xốp','description'=>'Bao xốp theo loại trái và quy cách.'],
        'rubber-band'=>['name'=>'Thun','description'=>'Thun dùng buộc và đóng gói sản phẩm.'],
    ];
}
function fruit_types(): array {
    return ['mango'=>'Xoài','guava'=>'Ổi','plum'=>'Mận','other'=>'Dùng chung / loại khác'];
}
function product_unit(array $product): string { return $product['unit'] ?? 'túi'; }
function category_name(string $category): string {
    return product_categories()[$category]['name'] ?? ['foam-box'=>'Thùng xốp (danh mục cũ)','plastic-bag'=>'Túi ni lông (danh mục cũ)'][$category] ?? 'Danh mục cũ';
}

// Normalize legacy records without changing SKU, prices, stock, versions or order snapshots.
function upgrade_catalog(array $state): array {
    foreach ($state['products'] as &$product) {
        $legacy = $product['category'] ?? 'custom';
        if (in_array($legacy, ['guava','mango','plum','custom'], true)) {
            $product['category'] = 'foam-wrap';
            $product['fruit_type'] ??= $legacy === 'custom' ? 'other' : $legacy;
        }
        if ($legacy === 'fruit-wrap') $product['category']='foam-wrap';
        if (in_array($legacy,['foam-box','plastic-bag'],true)) {
            $product['legacy_category']??=$legacy;
            $product['active']=false;
        }
        $product['fruit_type'] ??= 'other';
        $product['unit'] ??= ($product['category'] ?? '') === 'foam-box' ? 'thùng' : 'túi';
    }
    unset($product);
    $state['schema_version'] = 3;
    return $state;
}
