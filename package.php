<?php
require_once __DIR__ . '/includes/storage.php';

$token = $_GET['t'] ?? '';
$bundle = null;
$files = [];

if (is_string($token) && preg_match('/^[a-f0-9]{32}$/', $token)) {
    $bundle = find_bundle_by_token($token);
}

if ($bundle) {
    foreach ($bundle['file_tokens'] as $fileToken) {
        $link = find_link_by_token($fileToken);
        if ($link) {
            $files[] = $link;
        }
    }
}

if (!$bundle || !$files) {
    http_response_code(404);
}
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<title><?= $bundle ? htmlspecialchars($bundle['name']) : 'Documente indisponibile' ?> - Transilvania Nuts</title>
<link rel="icon" href="assets/img/favicon.jpeg">
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="viewer-body">
<?php if (!$bundle || !$files): ?>
    <div class="auth-box">
        <h1>Documente indisponibile</h1>
        <p>Linkul este invalid sau documentele au fost sterse.</p>
    </div>
<?php else: ?>
    <div class="viewer-header">
        <span><?= htmlspecialchars($bundle['name']) ?></span>
        <a id="openTab" href="pdf.php?t=<?= urlencode($files[0]['token']) ?>" target="_blank" rel="noopener">Deschide in tab nou</a>
    </div>
    <?php if (count($files) > 1): ?>
    <div class="doc-tabs">
        <?php foreach ($files as $i => $f): ?>
            <button type="button" class="doc-tab<?= $i === 0 ? ' active' : '' ?>" data-token="<?= htmlspecialchars($f['token']) ?>">
                <?= htmlspecialchars($f['original_name']) ?>
            </button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <iframe id="docFrame" class="viewer-frame" src="pdf.php?t=<?= urlencode($files[0]['token']) ?>"></iframe>
    <script>
        document.querySelectorAll('.doc-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.doc-tab').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                var url = 'pdf.php?t=' + encodeURIComponent(btn.dataset.token);
                document.getElementById('docFrame').src = url;
                document.getElementById('openTab').href = url;
            });
        });
    </script>
<?php endif; ?>
</body>
</html>
