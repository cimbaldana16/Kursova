<?php
// Екранує текст перед виведенням у HTML
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function set_flash(string $text, string $type = 'success'): void
{
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function all_classes(): array
{
    return query('SELECT * FROM classes ORDER BY CAST(name AS UNSIGNED), name')->fetchAll();
}
