<?php
require_once __DIR__ . '/includes/storage.php';

$token = $_GET['t'] ?? '';

if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
    http_response_code(404);
    exit('Document inexistent.');
}

$link = find_link_by_token($token);
if (!$link) {
    http_response_code(404);
    exit('Document inexistent.');
}

$path = UPLOADS_DIR . '/' . $link['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    exit('Document inexistent.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($link['original_name']) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
