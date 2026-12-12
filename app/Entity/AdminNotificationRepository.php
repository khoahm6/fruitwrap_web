<?php
declare(strict_types=1);

// Read receipts belong to the shared admin account, independently for each tab.
function admin_notification_reads(): array {
    if (uses_mysql()) {
        $reads = ['orders'=>[], 'leads'=>[]];
        foreach (mysql_connection()->query('SELECT kind, order_id FROM admin_notification_reads') as $row) {
            if (isset($reads[$row['kind']])) $reads[$row['kind']][$row['order_id']] = true;
        }
        return $reads;
    }
    return shop_store()['settings']['admin_notification_reads'] ?? ['orders'=>[], 'leads'=>[]];
}

function admin_notifications(array $state): array {
    $reads = admin_notification_reads();
    $unread = ['orders'=>[], 'leads'=>[]];
    foreach ($state['orders'] as $id=>$order) {
        if (!isset($reads['orders'][$id])) $unread['orders'][] = (string)$id;
    }
    foreach (read_leads() as $lead) {
        if (!isset($reads['leads'][$lead['id']])) $unread['leads'][] = (string)$lead['id'];
    }
    return $unread;
}

function admin_notifications_mark_read(string $kind, array $ids): void {
    if (!in_array($kind, ['orders','leads'], true)) throw new InvalidArgumentException('Invalid notification kind');
    if (!$ids) return;
    if (uses_mysql()) {
        $save = mysql_connection()->prepare('INSERT IGNORE INTO admin_notification_reads (kind, order_id, read_at) VALUES (?, ?, ?)');
        foreach ($ids as $id) $save->execute([$kind, $id, date(DATE_ATOM)]);
        return;
    }
    shop_store(function (&$state) use ($kind, $ids) {
        foreach ($ids as $id) $state['settings']['admin_notification_reads'][$kind][$id] = true;
    });
}
