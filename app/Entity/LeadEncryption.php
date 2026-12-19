<?php
declare(strict_types=1);

const LEAD_FIELDS = ['name','phone','product','quantity','message'];

function lead_key_path(): string {
    global $config;
    return $config['storage_dir'].'/lead-v1.key';
}

function lead_key(): string {
    if (!extension_loaded('sodium')) throw new RuntimeException('PHP chưa bật Sodium.');
    $key = @file_get_contents(lead_key_path());
    if ($key === false || strlen($key) !== 32) throw new RuntimeException('Thiếu hoặc sai khóa tư vấn.');
    return $key;
}

function seal_lead(array $row): array {
    $key = lead_key();
    $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
    $payload = [];
    foreach (LEAD_FIELDS as $field) {
        $payload[$field] = $row[$field];
        $row[$field] = '';
    }
    $cipher = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
        db_json($payload), 'lead:v1:'.$row['id'], $nonce, $key
    );
    // Use the existing TEXT column to keep the SQL and JSON storage formats compatible.
    $row['message'] = 'enc:v1:'.base64_encode($nonce.$cipher);
    return $row;
}

function open_lead(array $row): array {
    if ($row['phone'] !== '' && $row['name'] !== '') return $row;
    $key = lead_key();
    $data = str_starts_with($row['message'], 'enc:v1:') ? base64_decode(substr($row['message'],7),true) : false;
    $n = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
    if ($data === false || strlen($data) < $n + 16) throw new RuntimeException('Dữ liệu tư vấn không hợp lệ.');
    $plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
        substr($data,$n), 'lead:v1:'.$row['id'], substr($data,0,$n), $key
    );
    if ($plain === false) throw new RuntimeException('Không xác thực được dữ liệu tư vấn.');
    return array_replace($row,json_decode($plain,true,512,JSON_THROW_ON_ERROR));
}
