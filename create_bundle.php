<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

csrf_check();

$selected = $_POST['selected_tokens'] ?? [];
$name = trim($_POST['bundle_name'] ?? '');

if (!is_array($selected) || count($selected) < 1) {
    $_SESSION['flash_error'] = 'Selecteaza cel putin un document.';
    header('Location: dashboard.php');
    exit;
}

$validTokens = [];
foreach ($selected as $t) {
    if (is_string($t) && preg_match('/^[a-f0-9]{32}$/', $t) && find_link_by_token($t)) {
        $validTokens[] = $t;
    }
}

if (!$validTokens) {
    $_SESSION['flash_error'] = 'Documentele selectate nu au fost gasite.';
    header('Location: dashboard.php');
    exit;
}

if ($name === '') {
    $name = 'Documente ' . date('d.m.Y');
}

add_bundle([
    'token' => bin2hex(random_bytes(16)),
    'name' => $name,
    'file_tokens' => $validTokens,
    'created_at' => date('c'),
]);

$_SESSION['flash_success'] = 'Link comun creat cu succes.';
header('Location: dashboard.php');
exit;
