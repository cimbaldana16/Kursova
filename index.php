<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $login = trim($_POST['login'] ?? '');
    $user = query('SELECT * FROM users WHERE login = ?', [$login])->fetch();

    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        redirect('dashboard.php');
    }
    $error = 'Неправильний логін або пароль.';
}