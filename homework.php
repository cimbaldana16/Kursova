<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

$user = require_role('teacher', 'student', 'parent');
$isTeacher = $user['role'] === 'teacher';
$student = viewed_student($user);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('teacher');
    require_csrf();

    if (($_POST['action'] ?? '') === 'delete') {
        // Учитель може видалити лише своє завдання
        query('DELETE FROM homework WHERE id = ? AND teacher_id = ?', [(int) $_POST['id'], $user['id']]);
        set_flash('Завдання видалено.');
    } else {
        [$classId, $subjectId] = array_map('intval', explode('-', ($_POST['course'] ?? '') . '-0'));
        $dueDate = $_POST['due_date'] ?? '';
        $text = trim($_POST['description'] ?? '');

        if (!teaches((int) $user['id'], $classId, $subjectId) || !is_date($dueDate) || $text === '') {
            set_flash('Заповніть клас, дату й текст завдання.', 'error');
        } else {
            query(
                'INSERT INTO homework (class_id, subject_id, teacher_id, due_date, description) VALUES (?, ?, ?, ?, ?)',
                [$classId, $subjectId, $user['id'], $dueDate, $text]
            );
            set_flash('Завдання додано.');
        }
    }
    redirect('homework.php');
}

$rows = query(
    'SELECT h.*, s.name AS subject_name, c.name AS class_name
     FROM homework h
     JOIN subjects s ON s.id = h.subject_id
     JOIN classes c ON c.id = h.class_id
     WHERE ' . ($isTeacher ? 'h.teacher_id' : 'h.class_id') . ' = ?
     ORDER BY h.due_date, s.name',
    [$isTeacher ? $user['id'] : ($student['class_id'] ?? 0)]
)->fetchAll();

$today = date('Y-m-d');
$groups = [
    'Актуальні' => array_filter($rows, fn($row) => $row['due_date'] >= $today),
    'Минулі' => array_reverse(array_filter($rows, fn($row) => $row['due_date'] < $today)),
];

$title = 'Домашні завдання';
require __DIR__ . '/includes/header.php';
child_switch($user, $student);
?>
<?php if ($isTeacher): ?>
    <section class="panel">
        <h2>Нове завдання</h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <label>Предмет і клас
                <select name="course" required>
                    <?php foreach (teacher_courses((int) $user['id']) as $course): ?>
                        <option value="<?= $course['class_id'] . '-' . $course['subject_id'] ?>"><?= e($course['subject_name']) ?>, <?= e($course['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Виконати до <input type="date" name="due_date" min="<?= $today ?>" required></label>
            <label class="wide">Завдання <textarea name="description" rows="3" required></textarea></label>
            <button>Додати завдання</button>
        </form>
    </section>
<?php endif; ?>

<?php foreach ($groups as $name => $items): ?>
    <section class="panel">
        <h2><?= $name ?></h2>
        <?php if (!$items): ?><p>Завдань немає.</p><?php endif; ?>
        <?php foreach ($items as $item): ?>
            <article class="news">
                <h3><?= e($item['subject_name']) ?><?= $isTeacher ? ', ' . e($item['class_name']) : '' ?></h3>
                <time>до <?= format_date($item['due_date']) ?></time>
                <p><?= nl2br(e($item['description'])) ?></p>
                <?php if ($isTeacher): ?>
                    <form method="post" data-confirm="Видалити це завдання?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button class="link danger">Видалити</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php';
