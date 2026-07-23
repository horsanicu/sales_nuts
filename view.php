<?php
require_once __DIR__ . '/includes/storage.php';

$token = $_GET['t'] ?? '';

if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
    http_response_code(404);
    $link = null;
} else {
    $link = find_link_by_token($token);
}
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<title><?= $link ? htmlspecialchars($link['original_name']) : 'Document indisponibil' ?> - Transilvania Nuts</title>
<link rel="icon" href="assets/img/favicon.jpeg">
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="viewer-body">
<?php if (!$link): ?>
    <div class="auth-box">
        <img src="assets/img/logo.png" alt="Transilvania Nuts" class="brand-logo">
        <h1>Document indisponibil</h1>
        <p>Linkul este invalid sau documentul a fost sters.</p>
    </div>
<?php else: ?>
    <div class="viewer-header">
        <div class="viewer-brand">
            <img src="assets/img/logo.png" alt="Transilvania Nuts">
            <span><?= htmlspecialchars($link['original_name']) ?></span>
        </div>
        <a href="pdf.php?t=<?= urlencode($token) ?>" target="_blank" rel="noopener">Deschide in tab nou</a>
    </div>
    <iframe class="viewer-frame" src="pdf.php?t=<?= urlencode($token) ?>"></iframe>
<?php endif; ?>
</body>
</html>
