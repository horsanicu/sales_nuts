<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $auth = get_auth();

    if (!$auth || !password_verify($current, $auth['password_hash'])) {
        $error = 'Parola curenta este gresita.';
    } elseif (strlen($new) < 6) {
        $error = 'Parola noua trebuie sa aiba minim 6 caractere.';
    } elseif ($new !== $confirm) {
        $error = 'Parolele noi nu coincid.';
    } else {
        save_auth($auth['username'], $new);
        $success = 'Parola a fost schimbata cu succes.';
    }
}

$csrf = csrf_token();
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<title>Schimba parola - Transilvania Nuts</title>
<link rel="icon" href="assets/img/favicon.jpeg">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="page">
    <div class="topbar">
        <div class="topbar-brand">
            <img src="assets/img/logo.png" alt="Transilvania Nuts">
            <h1>Schimba parola</h1>
        </div>
        <a href="dashboard.php" class="logout-link">Inapoi la documente</a>
    </div>

    <?php if ($error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="post" class="auth-box" style="margin:0; box-shadow:none; padding:0;">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <label>Parola curenta
                <input type="password" name="current_password" required autofocus>
            </label>
            <label>Parola noua
                <input type="password" name="new_password" required minlength="6">
            </label>
            <label>Confirma parola noua
                <input type="password" name="confirm_password" required minlength="6">
            </label>
            <button type="submit">Schimba parola</button>
        </form>
    </div>
</div>
</body>
</html>
