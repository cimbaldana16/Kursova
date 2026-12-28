<?php
require_once __DIR__ . '/db.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

const ROLES = [
    'admin' => 'Адміністратор',
    'teacher' => 'Учитель',
    'student' => 'Учень',
    'parent' => 'Батьки',
];

function current_user(): ?array
{
    static $user = false;

    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $user = query('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
        }
    }

    return $user;
}

// Пускає на сторінку лише вказані ролі. Без аргументів: будь-кого, хто увійшов.
function require_role(string ...$roles): array
{
    $user = current_user();

    if (!$user) {
        header('Location: index.php');
        exit;
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('У вас немає доступу до цієї сторінки.');
    }

    return $user;
}

// CSRF-токен захищає форми від підроблених запитів з інших сайтів
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(?string $token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function require_csrf(): void
{
    if (!check_csrf($_POST['csrf'] ?? null)) {
        http_response_code(400);
        exit('Форма застаріла. Поверніться назад, оновіть сторінку і спробуйте ще раз.');
    }
}
