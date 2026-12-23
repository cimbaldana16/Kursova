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
$lists = [
    'class' => ['Класи', 'Назва класу, наприклад 7-А', query(
        "SELECT c.id, c.name, CONCAT('учнів: ', COUNT(u.id)) AS info FROM classes c LEFT JOIN users u ON u.class_id = c.id
         GROUP BY c.id, c.name ORDER BY CAST(c.name AS UNSIGNED), c.name"
    )->fetchAll()],
    'subject' => ['Предмети', 'Назва предмета', query(
        "SELECT s.id, s.name, CONCAT('уроків на тиждень: ', COUNT(l.id)) AS info FROM subjects s LEFT JOIN lessons l ON l.subject_id = s.id
         GROUP BY s.id, s.name ORDER BY s.name"
    )->fetchAll()],
];
$title = 'Класи і предмети';
require __DIR__ . '/includes/header.php';
?>
<div class="columns even">
    <?php foreach ($lists as $type => [$heading, $label, $items]): ?>
        <section class="panel">
            <h2><?= $heading ?></h2>
            <form method="post" class="filters">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="<?= $type ?>">
                <label><?= $label ?> <input name="name" maxlength="<?= $type === 'class' ? 10 : 100 ?>" required></label>
                <button>Додати</button>
            </form>
            <table>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <th scope="row"><?= e($item['name']) ?></th>
                        <td><?= e($item['info']) ?></td>
                        <td class="actions">
                            <form method="post" data-confirm="Видалити цей запис?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="type" value="<?= $type ?>">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button class="link danger">Видалити</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
