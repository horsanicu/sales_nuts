<?php
require_once __DIR__ . '/includes/auth.php';

if (get_auth() === null) {
    header('Location: setup.php');
} elseif (is_logged_in()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
