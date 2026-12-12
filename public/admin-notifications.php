<?php
require dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Type: application/json; charset=UTF-8');
if (!admin_session_valid()) {
    http_response_code(401);
    echo json_encode(['error'=>'unauthenticated']);
    exit;
}
session_write_close();
try {
    $unread = admin_notifications($shopState);
    echo json_encode(['orders'=>count($unread['orders']), 'leads'=>count($unread['leads'])]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    echo json_encode(['error'=>'unavailable']);
}
