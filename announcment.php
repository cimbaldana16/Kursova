<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

$user = require_role();
$isAdmin = $user['role'] === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin');
    require_csrf();

    if (($_POST['action'] ?? '') === 'delete') {
        query('DELETE FROM announcements WHERE id = ?', [(int) $_POST['id']]);
        set_flash('Оголошення видалено.');
    } else {
        $heading = mb_substr(trim($_POST['title'] ?? ''), 0, 150);
        $body = trim($_POST['body'] ?? '');
        if ($heading === '' || $body === '') {
            set_flash('Заповніть заголовок і текст.', 'error');
        } else {
            query('INSERT INTO announcements (author_id, title, body, created_at) VALUES (?, ?, ?, ?)',
                [$user['id'], $heading, $body, date('Y-m-d H:i:s')]);
            set_flash('Оголошення опубліковано.');
        }
    }
    redirect('announcements.php');
}

$items = query('SELECT * FROM announcements ORDER BY created_at DESC, id DESC')->fetchAll();

$title = 'Оголошення';
require __DIR__ . '/includes/header.php';
?>
<?php if ($isAdmin): ?>
    <section class="panel">
        <h2>Нове оголошення</h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <label class="wide">Заголовок <input name="title" maxlength="150" required></label>
            <label class="wide">Текст <textarea name="body" rows="4" required></textarea></label>
            <button>Опублікувати</button>
        </form>
    </section>
<?php endif; ?>
<section class="panel">
    <h2>Усі оголошення</h2>
    <?php if (!$items): ?><p>Оголошень поки немає.</p><?php endif; ?>
    <?php foreach ($items as $item): ?>
        <article class="news">
            <h3><?= e($item['title']) ?></h3>
            <time><?= format_date($item['created_at']) ?></time>
            <p><?= nl2br(e($item['body'])) ?></p>
            <?php if ($isAdmin): ?>
                <form method="post" data-confirm="Видалити це оголошення?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                    <button class="link danger">Видалити</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php';
