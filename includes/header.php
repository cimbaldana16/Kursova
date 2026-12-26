<?php
// Перед підключенням сторінка задає $title і $user
$menu = [
    'dashboard.php' => ['Головна', ['admin', 'teacher', 'student', 'parent']],
    'schedule.php' => ['Розклад', ['admin', 'teacher', 'student', 'parent']],
    'journal.php' => ['Журнал', ['teacher']],
    'grades.php' => ['Оцінки', ['student', 'parent']],
    'homework.php' => ['Домашні завдання', ['teacher', 'student', 'parent']],
    'users.php' => ['Користувачі', ['admin']],
    'classes.php' => ['Класи і предмети', ['admin']],
];
$page = basename($_SERVER['SCRIPT_NAME']);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= csrf_token() ?>">
    <title><?= e($title) ?> | Система школи</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="dashboard.php">Система школи</a>
    <button class="menu-button" type="button" aria-expanded="false" aria-controls="menu">Меню</button>
</header>
<aside class="sidebar" id="menu">
    <nav>
        <?php foreach ($menu as $file => [$name, $roles]): ?>
            <?php if (in_array($user['role'], $roles, true)): ?>
                <a href="<?= $file ?>"<?= $page === $file ? ' class="active" aria-current="page"' : '' ?>><?= $name ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="account">
        <strong><?= e($user['full_name']) ?></strong>
        <span><?= ROLES[$user['role']] ?></span>
        <a href="logout.php">Вийти</a>
    </div>
</aside>
<main>
    <h1><?= e($title) ?></h1>
    <?php if ($flash): ?>
        <p class="message <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></p>
    <?php endif; ?>
