<?php
declare(strict_types=1);

// Copy config.local.example.php to config.local.php to customize this website.
$config = [
    'brand' => 'Doanh Nghiệp A',
    'tagline' => 'Nâng niu trái ngon, trọn vẹn hành trình',
    'phone' => '123456789',
    'zalo_phone' => '123456789', // Placeholder. Replace with an actual Zalo phone number.
    'email' => '',
    'address' => '',
    'demo' => true,
    'admin_password_hash' => getenv('ADMIN_PASSWORD_HASH') ?: '',
    'storage_dir' => getenv('LEAD_STORAGE_DIR') ?: __DIR__ . '/storage',
    'db_driver' => 'mysql', // JSON remains available only for migration/offline tests.
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'fruitwrap',
    'db_user' => 'fruitwrap',
    'db_password' => '',
];
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace($config, require __DIR__ . '/config.local.php');
}
// Explicit environment overrides also isolate test data from a local configuration.
foreach (['ADMIN_PASSWORD_HASH'=>'admin_password_hash', 'LEAD_STORAGE_DIR'=>'storage_dir'] as $env => $key) {
    $value = getenv($env);
    if ($value !== false && $value !== '') $config[$key] = $value;
}
foreach (['DB_DRIVER'=>'db_driver','DB_HOST'=>'db_host','DB_PORT'=>'db_port','DB_NAME'=>'db_name','DB_USER'=>'db_user','DB_PASSWORD'=>'db_password'] as $env=>$key) {
    $value = getenv($env);
    if ($value !== false) $config[$key] = $value;
}
return $config;
