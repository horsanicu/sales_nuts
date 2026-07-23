<?php
require_once __DIR__ . '/includes/auth.php';

if (get_auth() !== null) {
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Completeaza user si parola.';
    } elseif ($password !== $confirm) {
        $error = 'Parolele nu coincid.';
    } elseif (strlen($password) < 6) {
        $error = 'Parola trebuie sa aiba minim 6 caractere.';
    } else {
        if (!is_dir(DATA_DIR)) {
            mkdir(DATA_DIR, 0755, true);
        }
        save_auth($username, $password);
        header('Location: login.php');
        exit;
    }
}

$csrf = csrf_token();
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<title>Configurare cont admin - Transilvania Nuts</title>
<link rel="icon" href="assets/img/favicon.jpeg">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth-box">
    <img src="assets/img/logo.png" alt="Transilvania Nuts" class="brand-logo">
    <h1>Configurare cont admin</h1>
    <p class="muted">Primul pas: creeaza contul de administrator.</p>
    <?php if ($error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label>Utilizator
            <input type="text" name="username" required autofocus>
        </label>
        <label>Parola
            <input type="password" name="password" required minlength="6">
        </label>
        <label>Confirma parola
            <input type="password" name="confirm" required minlength="6">
        </label>
        <button type="submit">Creeaza cont</button>
    </form>
</div>
</body>
</html>
