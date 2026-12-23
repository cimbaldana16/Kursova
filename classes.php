<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

$user = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    // Назва таблиці береться лише з цього списку, а не з форми
    $table = ($_POST['type'] ?? '') === 'class' ? 'classes' : 'subjects';

    try {
        if (($_POST['action'] ?? '') === 'delete') {
            query("DELETE FROM $table WHERE id = ?", [(int) $_POST['id']]);
            set_flash('Запис видалено.');
        } else {
            $name = trim($_POST['name'] ?? '');
            if ($name === '' || mb_strlen($name) > ($table === 'classes' ? 10 : 100)) {
                set_flash('Введіть коректну назву.', 'error');
            } else {
                query("INSERT INTO $table (name) VALUES (?)", [$name]);
                set_flash('Запис додано.');
            }
        }
    } catch (PDOException $ex) {
        set_flash(($_POST['action'] ?? '') === 'delete'
            ? 'Запис використовується, тому видалити його не можна.'
            : 'Така назва вже існує.', 'error');
    }
    redirect('classes.php');
}
