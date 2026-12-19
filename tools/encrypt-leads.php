<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$config = require dirname(__DIR__).'/config.php';
require dirname(__DIR__).'/app/shop.php';
try {
    if (!extension_loaded('sodium')) throw new RuntimeException('Hãy bật extension=sodium trong php.ini.');
    $path = lead_key_path();
    if (!is_file($path)) {
        if (!in_array('--init',$argv,true)) throw new RuntimeException('Thiếu khóa. Khôi phục khóa cũ nếu đã có dữ liệu mã hóa.');
        if (uses_mysql() && mysql_connection()->query("SELECT COUNT(*) FROM leads WHERE phone=''")->fetchColumn()) {
            throw new RuntimeException('Đã có dữ liệu mã hóa. Cần khôi phục khóa gốc.');
        }
        if (!is_dir(dirname($path))) mkdir(dirname($path),0700,true);
        umask(0077);
        $file = fopen($path,'xb');
        if (!$file || fwrite($file, random_bytes(32)) !== 32) throw new RuntimeException('Không tạo được khóa.');
        fclose($file);
    }
    lead_key();
    if (!uses_mysql()) exit("Đã chuẩn bị khóa cho yêu cầu mới.\n");
    $pdo = mysql_connection();
    $pdo->beginTransaction();
    $pdo->query('SELECT id FROM shop_meta WHERE id=1 FOR UPDATE')->fetchColumn();
    $rows = $pdo->query('SELECT * FROM leads FOR UPDATE')->fetchAll();
    $save = $pdo->prepare("UPDATE leads SET name='',phone='',product='',quantity='',message=? WHERE id=?");
    $check = $pdo->prepare('SELECT * FROM leads WHERE id=?');
    $count = 0;
    foreach ($rows as $row) {
        if ($row['phone'] === '') { open_lead($row); continue; }
        $sealed = seal_lead($row);
        $save->execute([$sealed['message'],$row['id']]);
        $check->execute([$row['id']]);
        if (open_lead($check->fetch()) !== $row) throw new RuntimeException('Đối chiếu thất bại.');
        $count++;
    }
    $pdo->commit();
    echo "Đã mã hóa $count yêu cầu. Tổng số đã kiểm tra: ".count($rows)."\n";
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR,$error->getMessage().PHP_EOL);
    exit(1);
}
