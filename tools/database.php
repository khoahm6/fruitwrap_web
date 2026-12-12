<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$config=require dirname(__DIR__).'/config.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
require dirname(__DIR__).'/app/shop.php';
require dirname(__DIR__).'/app/Entity/LeadRepository.php';
try {
    if (!uses_mysql()) throw new RuntimeException('Đặt db_driver=mysql trong config.local.php trước khi khởi tạo.');
    if (in_array('--schema-only',$argv,true)) {
        mysql_schema_install();
        fwrite(STDOUT,"Đã bổ sung các bảng còn thiếu; giữ nguyên dữ liệu và mật khẩu admin.\n");
        exit;
    }
    if (in_array('--create-database',$argv,true)) mysql_connection(false)->exec('CREATE DATABASE IF NOT EXISTS `'.$config['db_name'].'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $hasJson=is_file($config['storage_dir'].'/shop.json') || is_file($config['storage_dir'].'/leads.jsonl');
    if ($hasJson && !in_array('--import-json',$argv,true)) throw new RuntimeException('Có dữ liệu JSON cũ. Sao lưu rồi dùng --import-json để chuyển, không tự thay bằng dữ liệu mẫu.');
    $state=shop_seed(); $leads=[];
    if ($hasJson) {
        $config['db_driver']='json'; $state=shop_store(); $leads=read_leads(); $config['db_driver']='mysql';
    }
    $created=mysql_initialize($state,$leads);
    if ($created && $config['admin_password_hash']!=='' && !admin_configured()) store_admin_hash($config['admin_password_hash']);
    fwrite(STDOUT,$created?"Đã khởi tạo các bảng MySQL và dữ liệu. Tệp JSON cũ được giữ nguyên.\n":"Database đã khởi tạo; không ghi đè dữ liệu.\n");
    if (!admin_configured()) fwrite(STDOUT,"Tạo mật khẩu admin bằng: php tools/admin.php\n");
} catch (Throwable $error) { fwrite(STDERR,$error->getMessage()."\n"); exit(1); }
