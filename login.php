<?php
require_once __DIR__ . '/includes/auth.php';

if (get_auth() === null) {
    header('Location: setup.php');
    exit;
}

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $auth = get_auth();

    if ($auth && hash_equals($auth['username'], $username) && password_verify($password, $auth['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        add_login($auth['username'], $_SERVER['REMOTE_ADDR'] ?? '');
        header('Location: dashboard.php');
        exit;
    }

    $error = 'User sau parola incorecta.';
}

$csrf = csrf_token();
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<title>Autentificare - Transilvania Nuts</title>
<link rel="icon" href="assets/img/favicon.jpeg">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth-box">
    <img src="assets/img/logo.png" alt="Transilvania Nuts" class="brand-logo">
    <h1>Autentificare</h1>
    <?php if ($error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label>Utilizator
            <input type="text" name="username" required autofocus>
        </label>
        <label>Parola
            <input type="password" name="password" required>
        </label>
        <button type="submit">Login</button>
    </form>
</div>
</body>
</html>
