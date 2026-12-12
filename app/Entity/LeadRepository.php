<?php
declare(strict_types=1);

function leads_path(): string { global $config; return $config['storage_dir'] . '/leads.jsonl'; }
function read_leads(): array {
    if (uses_mysql()) return mysql_read_leads();
    if (!is_file(leads_path())) return [];
    $file = fopen(leads_path(), 'rb');
    if (!$file) throw new RuntimeException('Không thể đọc dữ liệu.');
    $rows = [];
    try {
        if (!flock($file, LOCK_SH)) throw new RuntimeException('Không thể khóa dữ liệu.');
        while (($line = fgets($file)) !== false) {
            $row = json_decode($line, true);
            if (is_array($row)) $rows[] = $row;
        }
    } finally { flock($file, LOCK_UN); fclose($file); }
    return array_reverse($rows);
}
function save_lead(array $lead): void {
    global $config;
    if (uses_mysql()) { mysql_save_lead($lead); return; }
    if (!is_dir($config['storage_dir']) && !mkdir($config['storage_dir'], 0700, true)) throw new RuntimeException('Không thể tạo nơi lưu dữ liệu.');
    $file = fopen(leads_path(), 'c+b');
    if (!$file) throw new RuntimeException('Không thể lưu dữ liệu.');
    try {
        if (!flock($file, LOCK_EX)) throw new RuntimeException('Không thể khóa dữ liệu.');
        while (($line = fgets($file)) !== false) {
            $row = json_decode($line, true);
            if ($row && ($row['ip_hash'] ?? '') === $lead['ip_hash'] && time() - (int)$row['timestamp'] < 60) {
                throw new DomainException('Bạn vừa gửi yêu cầu. Vui lòng chờ một phút trước khi gửi lại.');
            }
        }
        $data = json_encode($lead, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        fseek($file, 0, SEEK_END);
        $offset = ftell($file);
        if (fwrite($file, $data) !== strlen($data) || !fflush($file)) {
            ftruncate($file, $offset);
            throw new RuntimeException('Không thể hoàn tất lưu dữ liệu.');
        }
    } finally { flock($file, LOCK_UN); fclose($file); }
}
