<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

csrf_check();

$maxSize = 20 * 1024 * 1024; // 20 MB

function fail(string $message): void
{
    $_SESSION['flash_error'] = $message;
    header('Location: dashboard.php');
    exit;
}

if (empty($_FILES['pdf']) || $_FILES['pdf']['error'] === UPLOAD_ERR_NO_FILE) {
    fail('Alege un fisier PDF.');
}

$file = $_FILES['pdf'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    fail('Eroare la incarcare (cod ' . $file['error'] . ').');
}

if ($file['size'] > $maxSize) {
    fail('Fisierul depaseste 20 MB.');
}

$originalName = $file['name'];
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if ($ext !== 'pdf') {
    fail('Sunt acceptate doar fisiere .pdf.');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);
if ($mime !== 'application/pdf') {
    fail('Fisierul nu este un PDF valid.');
}

$handle = fopen($file['tmp_name'], 'rb');
$header = fread($handle, 5);
fclose($handle);
if ($header !== '%PDF-') {
    fail('Fisierul nu este un PDF valid.');
}

if (!is_dir(UPLOADS_DIR)) {
    mkdir(UPLOADS_DIR, 0755, true);
}

$storedName = bin2hex(random_bytes(16)) . '.pdf';
$destination = UPLOADS_DIR . '/' . $storedName;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    fail('Nu am putut salva fisierul pe server.');
}

$token = bin2hex(random_bytes(16));

add_link([
    'token' => $token,
    'original_name' => $originalName,
    'stored_name' => $storedName,
    'uploaded_at' => date('c'),
]);

$_SESSION['flash_success'] = 'Fisier incarcat cu succes.';
header('Location: dashboard.php');
exit;
