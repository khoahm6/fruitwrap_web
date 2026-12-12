<?php
declare(strict_types=1);

function catalog_text(string $text): string {
    $text = str_replace(['đ','Đ'], ['d','D'], $text);
    $plain = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    return strtolower($plain === false ? $text : $plain);
}
function catalog_request(array $state, array $query): array {
    $categories = product_categories();
    $category = is_string($query['category'] ?? null) ? $query['category'] : '';
    if ($category==='fruit-wrap') $category='foam-wrap';
    $fruit = is_string($query['fruit'] ?? null) ? $query['fruit'] : '';
    $search = is_string($query['q'] ?? null) ? trim(substr($query['q'], 0, 200)) : '';
    if ($category !== '' && !isset($categories[$category])) throw new DomainException('Danh mục không tồn tại.');
    if ($fruit !== '' && !isset(fruit_types()[$fruit])) throw new DomainException('Kiểu sản phẩm không hợp lệ.');
    $active = array_values(array_filter($state['products'], fn($p)=>$p['active']));
    $counts = array_fill_keys(array_keys($categories), 0);
    foreach ($active as $product) if (isset($counts[$product['category']])) $counts[$product['category']]++;
    $categoryProducts = array_values(array_filter($active, fn($p)=>$category === '' || $p['category'] === $category));
    $availableFruits = [];
    foreach ($categoryProducts as $product) $availableFruits[$product['fruit_type']] = fruit_types()[$product['fruit_type']] ?? 'Loại khác';
    $found = array_values(array_filter($categoryProducts, function ($p) use ($fruit, $search) {
        return ($fruit === '' || $p['fruit_type'] === $fruit) && ($search === '' || str_contains(catalog_text($p['name'].' '.$p['code'].' '.$p['fruit']), catalog_text($search)));
    }));
    return compact('categories','category','fruit','search','counts','availableFruits','found');
}

function product_variants(array $state, array $product): array {
    return array_values(array_filter($state['products'], fn($p)=>$p['active'] && $p['category'] === $product['category']));
}
