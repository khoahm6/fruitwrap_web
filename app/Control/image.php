<?php

$file = is_string($_GET['file'] ?? null) ? $_GET['file'] : '';
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $file, $match)) { http_response_code(404); exit; }
$path = $config['storage_dir'] . '/images/' . $file;
if (!is_file($path)) { http_response_code(404); exit; }
header('Content-Type: ' . ['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][$match[1]]);
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline');
readfile($path);
