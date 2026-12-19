<?php
declare(strict_types=1);
require_once __DIR__.'/LeadEncryption.php';

function mysql_read_leads(): array {
    $rows=mysql_connection()->query('SELECT * FROM leads ORDER BY timestamp DESC,id DESC')->fetchAll();
    foreach ($rows as &$row) { $row['timestamp']=(int)$row['timestamp']; $row['consent']=(bool)$row['consent']; }
    return array_map('open_lead', $rows);
}
function mysql_insert_lead(PDO $pdo, array $lead): void {
    $lead = seal_lead($lead);
    $pdo->prepare('INSERT INTO leads (id,timestamp,created_at,name,phone,product,quantity,message,consent,ip_hash) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$lead['id'],$lead['timestamp'],$lead['created_at'],$lead['name'],$lead['phone'],$lead['product'],(string)$lead['quantity'],$lead['message'],(int)$lead['consent'],$lead['ip_hash']]);
}
function mysql_save_lead(array $lead): void {
    $pdo=mysql_connection(); $pdo->beginTransaction();
    try {
        $pdo->query('SELECT id FROM shop_meta WHERE id=1 FOR UPDATE')->fetchColumn();
        $query=$pdo->prepare('SELECT timestamp FROM leads WHERE ip_hash=? ORDER BY timestamp DESC LIMIT 1');
        $query->execute([$lead['ip_hash']]); $last=$query->fetchColumn();
        if ($last!==false && time()-(int)$last<60) throw new DomainException('Bạn vừa gửi yêu cầu. Vui lòng chờ một phút trước khi gửi lại.');
        mysql_insert_lead($pdo,$lead); $pdo->commit();
    } catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
}
