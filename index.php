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
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вхід | Система школи</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
<main class="login">
    <h1>Система школи</h1>
    <p>Розклад, журнал, оцінки й домашні завдання.</p>
    <?php if ($error): ?>
        <p class="message error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Логін
            <input name="login" value="<?= e($login) ?>" autocomplete="username" required autofocus>
        </label>
        <label>Пароль
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button>Увійти</button>
    </form>
</main>
</body>
</html>
