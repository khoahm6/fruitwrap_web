<?php
declare(strict_types=1);

function uses_mysql(): bool {
    global $config;
    if (!in_array($config['db_driver'], ['json','mysql'], true)) throw new RuntimeException('DB_DRIVER không hợp lệ.');
    return $config['db_driver'] === 'mysql';
}
function mysql_connection(bool $withDatabase = true): PDO {
    global $config;
    static $connections = [];
    $key = $withDatabase ? 'database' : 'server';
    if (isset($connections[$key])) return $connections[$key];
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('PHP chưa bật pdo_mysql. Chạy bằng tools/serve.ps1 hoặc bật extension trong php.ini.');
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $config['db_name'])) throw new RuntimeException('Tên database không hợp lệ.');
    $host = $config['db_host']; $port = (int)$config['db_port'];
    if (!preg_match('/^[a-zA-Z0-9.:-]+$/D', $host) || $port < 1 || $port > 65535) throw new RuntimeException('Địa chỉ MySQL không hợp lệ.');
    $dsn = 'mysql:host='.$host.';port='.$port.';charset=utf8mb4'.($withDatabase?';dbname='.$config['db_name']:'');
    return $connections[$key] = new PDO($dsn, $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT=>5,
    ]);
}
function db_json(mixed $value): string { return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR); }
function mysql_schema_install(): void {
    $pdo = mysql_connection();
    $sql = file_get_contents(dirname(__DIR__,2).'/database/schema.sql');
    foreach (explode(';', $sql) as $statement) if (trim($statement) !== '') $pdo->exec($statement);
}
function mysql_state_read(PDO $pdo): array {
    $products=[];
    foreach ($pdo->query('SELECT * FROM products ORDER BY id') as $row) {
        foreach (['stock','version'] as $key) $row[$key]=(int)$row[$key];
        $row['price']=$row['price']===null?null:(int)$row['price']; $row['active']=(bool)$row['active'];
        if ($row['legacy_category']===null) unset($row['legacy_category']);
        $products[$row['id']]=$row;
    }
    $orders=[];
    foreach ($pdo->query('SELECT * FROM orders ORDER BY created_at, id') as $row) {
        $order=array_diff_key($row,array_flip(['customer_json','quote_json','bank_json','history_json']));
        foreach (['customer','quote','bank','history'] as $key) $order[$key]=$row[$key.'_json']===null?null:json_decode($row[$key.'_json'],true,512,JSON_THROW_ON_ERROR);
        $order['version']=(int)$order['version']; $orders[$order['id']]=$order;
    }
    $inventory=[];
    foreach ($pdo->query('SELECT * FROM inventory_movements ORDER BY id') as $row) $inventory[]=['time'=>$row['movement_time'],'product_id'=>$row['product_id'],'delta'=>(int)$row['delta'],'after'=>(int)$row['stock_after'],'reason'=>$row['reason']];
    $settings=$pdo->query('SELECT settings_json FROM shop_settings WHERE id=1')->fetchColumn();
    if ($settings===false) throw new RuntimeException('Database chưa được khởi tạo. Chạy tools/database.php.');
    return ['schema_version'=>3,'products'=>$products,'orders'=>$orders,'inventory'=>$inventory,'settings'=>json_decode($settings,true,512,JSON_THROW_ON_ERROR)];
}
function mysql_state_write(PDO $pdo, array $state, array $before): void {
    if (array_diff_key($before['products'],$state['products']) || array_diff_key($before['orders'],$state['orders'])) throw new DomainException('Không xóa cứng sản phẩm hoặc đơn có lịch sử.');
    $columns=['id','name','code','category','fruit_type','unit','label','fruit','size','color','price','stock','active','version','image','description','legacy_category'];
    $insertProduct=$pdo->prepare('INSERT INTO products (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',array_fill(0,count($columns),'?')).')');
    $updateProduct=$pdo->prepare('UPDATE products SET '.implode(',',array_map(fn($c)=>'`'.$c.'`=?',array_slice($columns,1))).' WHERE id=?');
    foreach ($state['products'] as $id=>$p) {
        if (($before['products'][$id]??null)===$p) continue;
        $values=[]; foreach ($columns as $column) $values[]=$column==='active'?(int)$p['active']:($p[$column]??null);
        if (isset($before['products'][$id])) { $key=array_shift($values); $values[]=$key; $updateProduct->execute($values); }
        else $insertProduct->execute($values);
    }
    $save=$pdo->prepare('INSERT INTO orders (id,token,nonce,created_at,client_hash,customer_json,quote_json,bank_json,history_json,status,payment_status,version) VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE customer_json=VALUES(customer_json),quote_json=VALUES(quote_json),bank_json=VALUES(bank_json),history_json=VALUES(history_json),status=VALUES(status),payment_status=VALUES(payment_status),version=VALUES(version)');
    $deleteItems=$pdo->prepare('DELETE FROM order_items WHERE order_id=?');
    $insertItem=$pdo->prepare('INSERT INTO order_items (order_id,line_number,product_id,name,code,unit,price,quantity,total) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($state['orders'] as $id=>$order) {
        if (($before['orders'][$id]??null)===$order) continue;
        $save->execute([$id,$order['token'],$order['nonce'],$order['created_at'],$order['client_hash']??'',db_json($order['customer']),db_json($order['quote']),$order['bank']===null?null:db_json($order['bank']),db_json($order['history']),$order['status'],$order['payment_status'],$order['version']]);
        $deleteItems->execute([$id]);
        foreach ($order['quote']['lines'] as $index=>$line) $insertItem->execute([$id,$index,$line['id'],$line['name'],$line['code'],product_unit($line),$line['price'],$line['quantity'],$line['total']]);
    }
    $oldCount=count($before['inventory']);
    if (array_slice($state['inventory'],0,$oldCount)!==$before['inventory']) throw new DomainException('Sổ kho chỉ được ghi bổ sung.');
    $insert=$pdo->prepare('INSERT INTO inventory_movements (product_id,movement_time,delta,stock_after,reason) VALUES (?,?,?,?,?)');
    foreach (array_slice($state['inventory'],$oldCount) as $row) $insert->execute([$row['product_id'],$row['time'],$row['delta'],$row['after'],$row['reason']]);
    if ($state['settings']!==$before['settings']) $pdo->prepare('INSERT INTO shop_settings (id,settings_json) VALUES (1,?) ON DUPLICATE KEY UPDATE settings_json=VALUES(settings_json)')->execute([db_json($state['settings'])]);
}
function mysql_initialize(array $state, array $leads=[]): bool {
    mysql_schema_install(); $pdo=mysql_connection(); $pdo->beginTransaction();
    try {
        $ready=$pdo->query('SELECT initialized FROM shop_meta WHERE id=1 FOR UPDATE')->fetchColumn();
        if ($ready) { $pdo->commit(); return false; }
        if ((int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn()>0) throw new RuntimeException('Database có dữ liệu nhưng chưa hoàn tất khởi tạo. Không tự ghi đè.');
        mysql_state_write($pdo,upgrade_catalog($state),['products'=>[],'orders'=>[],'inventory'=>[],'settings'=>[]]);
        foreach ($leads as $lead) mysql_insert_lead($pdo,$lead);
        $pdo->exec('UPDATE shop_meta SET initialized=1,revision=1,schema_version=3 WHERE id=1');
        $pdo->commit(); return true;
    } catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
}
function mysql_shop_store(?callable $change=null): mixed {
    $pdo=mysql_connection(); $pdo->beginTransaction();
    try {
        $meta=$pdo->query('SELECT initialized FROM shop_meta WHERE id=1'.($change?' FOR UPDATE':''))->fetchColumn();
        if (!$meta) throw new RuntimeException('Database chưa được khởi tạo. Chạy tools/database.php.');
        $before=mysql_state_read($pdo); $state=upgrade_catalog($before);
        $result=$change?$change($state):$state;
        if ($change) {
            mysql_state_write($pdo,$state,$before);
            $pdo->exec('UPDATE shop_meta SET revision=revision+1,schema_version=3 WHERE id=1');
        }
        $pdo->commit(); return $result;
    } catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
}
