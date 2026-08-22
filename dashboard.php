<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if (isset($_GET['delete']) && preg_match('/^[a-f0-9]{32}$/', $_GET['delete'])) {
    $token = $_GET['delete'];
    if (isset($_GET['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_GET['csrf'])) {
        $link = find_link_by_token($token);
        if ($link) {
            $path = UPLOADS_DIR . '/' . $link['stored_name'];
            if (is_file($path)) {
                unlink($path);
            }
            delete_link_by_token($token);
            $_SESSION['flash_success'] = 'Document sters.';
        }
    }
    header('Location: dashboard.php');
    exit;
}

if (isset($_GET['delete_bundle']) && preg_match('/^[a-f0-9]{32}$/', $_GET['delete_bundle'])) {
    $token = $_GET['delete_bundle'];
    if (isset($_GET['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_GET['csrf'])) {
        delete_bundle_by_token($token);
        $_SESSION['flash_success'] = 'Pachet sters.';
    }
    header('Location: dashboard.php');
    exit;
}

$csrf = csrf_token();
$links = array_reverse(get_links());
$bundles = array_reverse(get_bundles());
$logins = array_reverse(get_logins());
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/');
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<title>Panou administrare documente - Transilvania Nuts</title>
<link rel="icon" href="assets/img/favicon.jpeg">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="page">
    <div class="topbar">
        <div class="topbar-brand">
            <img src="assets/img/logo.png" alt="Transilvania Nuts">
            <h1>Documente PDF</h1>
        </div>
        <div>
            <a href="change_password.php" class="logout-link">Schimba parola</a>
            &nbsp;|&nbsp;
            <a href="logout.php" class="logout-link">Iesire</a>
        </div>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert"><?= htmlspecialchars($flashError) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Autentificari (<?= count($logins) ?>)</h2>
        <?php if (!$logins): ?>
            <p class="muted">Nicio autentificare inregistrata inca.</p>
        <?php else: ?>
            <table class="links-table">
                <thead>
                    <tr>
                        <th>Utilizator</th>
                        <th>IP</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($logins, 0, 20) as $entry): ?>
                    <tr>
                        <td><?= htmlspecialchars($entry['username'] ?? '') ?></td>
                        <td><?= htmlspecialchars($entry['ip'] ?? '') ?></td>
                        <td><?= htmlspecialchars(date('d.m.Y H:i', strtotime($entry['at'] ?? 'now'))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Incarca un PDF nou</h2>
        <form method="post" action="upload.php" enctype="multipart/form-data" class="upload-form">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="file" name="pdf" accept="application/pdf" required>
            <button type="submit">Incarca</button>
        </form>
    </div>

    <div class="card">
        <h2>Pachete (un singur link pentru mai multe documente)</h2>
        <?php if (!$bundles): ?>
            <p class="muted">Niciun pachet creat inca. Selecteaza documente mai jos si creeaza unul.</p>
        <?php else: ?>
            <table class="links-table">
                <thead>
                    <tr>
                        <th>Nume pachet</th>
                        <th>Documente incluse</th>
                        <th>Link pentru client</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($bundles as $bundle):
                    $publicUrl = $baseUrl . '/package.php?t=' . urlencode($bundle['token']);
                    $fileNames = array_map(function ($t) {
                        $l = find_link_by_token($t);
                        return $l ? $l['original_name'] : null;
                    }, $bundle['file_tokens']);
                    $fileNames = array_filter($fileNames);
                ?>
                    <tr>
                        <td><?= htmlspecialchars($bundle['name']) ?></td>
                        <td><p class="bundle-files"><?= htmlspecialchars(implode(', ', $fileNames)) ?></p></td>
                        <td>
                            <input type="text" readonly value="<?= htmlspecialchars($publicUrl) ?>" class="link-input" onclick="this.select()">
                        </td>
                        <td class="row-actions">
                            <a href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" rel="noopener">Vezi</a>
                            <a href="dashboard.php?delete_bundle=<?= urlencode($bundle['token']) ?>&csrf=<?= urlencode($csrf) ?>"
                               class="danger-link"
                               onclick="return confirm('Stergi acest pachet? Documentele individuale raman.');">Sterge</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Documente incarcate</h2>
        <?php if (!$links): ?>
            <p class="muted">Niciun document incarcat inca.</p>
        <?php else: ?>
            <form method="post" action="create_bundle.php">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <table class="links-table">
                    <thead>
                        <tr>
                            <th class="select-col"></th>
                            <th>Fisier</th>
                            <th>Data</th>
                            <th>Link pentru client</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($links as $link):
                        $publicUrl = $baseUrl . '/view.php?t=' . urlencode($link['token']);
                    ?>
                        <tr>
                            <td class="select-col">
                                <input type="checkbox" name="selected_tokens[]" value="<?= htmlspecialchars($link['token']) ?>">
                            </td>
                            <td><?= htmlspecialchars($link['original_name']) ?></td>
                            <td><?= htmlspecialchars(date('d.m.Y H:i', strtotime($link['uploaded_at']))) ?></td>
                            <td>
                                <input type="text" readonly value="<?= htmlspecialchars($publicUrl) ?>" class="link-input" onclick="this.select()">
                            </td>
                            <td class="row-actions">
                                <a href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" rel="noopener">Vezi</a>
                                <a href="dashboard.php?delete=<?= urlencode($link['token']) ?>&csrf=<?= urlencode($csrf) ?>"
                                   class="danger-link"
                                   onclick="return confirm('Stergi acest document?');">Sterge</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="bundle-form-row">
                    <input type="text" name="bundle_name" placeholder="Nume pachet (ex: Documente Iulie 2026)">
                    <button type="submit">Creeaza link comun din selectate</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
