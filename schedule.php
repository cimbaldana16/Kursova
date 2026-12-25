<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

$user = require_role();
$isAdmin = $user['role'] === 'admin';
$student = viewed_student($user);
$classes = all_classes();
$classId = $isAdmin ? (int) ($_GET['class'] ?? $classes[0]['id'] ?? 0) : (int) ($student['class_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin');
    require_csrf();
    $classId = (int) ($_POST['class_id'] ?? 0);

    if (($_POST['action'] ?? '') === 'delete') {
        query('DELETE FROM lessons WHERE id = ?', [(int) $_POST['id']]);
        set_flash('Урок видалено з розкладу.');
    } else {
        $weekday = (int) ($_POST['weekday'] ?? 0);
        $number = (int) ($_POST['lesson_number'] ?? 0);
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $isTeacher = query("SELECT 1 FROM users WHERE id = ? AND role = 'teacher'", [$teacherId])->fetch();

        // Клас і вчитель не можуть мати два уроки в один час
        $busy = query(
            'SELECT class_id FROM lessons
             WHERE weekday = ? AND lesson_number = ? AND (class_id = ? OR teacher_id = ?) LIMIT 1',
            [$weekday, $number, $classId, $teacherId]
        )->fetch();

        if (!isset(WEEKDAYS[$weekday], LESSON_TIMES[$number]) || !$isTeacher) {
            set_flash('Перевірте день, номер уроку та вчителя.', 'error');
        } elseif ($busy) {
            set_flash((int) $busy['class_id'] === $classId
                ? 'У класу вже є урок у цей час.'
                : 'Учитель у цей час веде урок в іншому класі.', 'error');
        } else {
            query(
                'INSERT INTO lessons (class_id, subject_id, teacher_id, weekday, lesson_number, room)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$classId, (int) $_POST['subject_id'], $teacherId, $weekday, $number,
                    mb_substr(trim($_POST['room'] ?? ''), 0, 10)]
            );
            set_flash('Урок додано до розкладу.');
        }
    }
    redirect('schedule.php?class=' . $classId);
}

$byTeacher = $user['role'] === 'teacher';
$rows = query(
    'SELECT l.*, s.name AS subject_name, c.name AS class_name, t.full_name AS teacher_name
     FROM lessons l
     JOIN subjects s ON s.id = l.subject_id
     JOIN classes c ON c.id = l.class_id
     JOIN users t ON t.id = l.teacher_id
     WHERE ' . ($byTeacher ? 'l.teacher_id' : 'l.class_id') . ' = ?
     ORDER BY l.weekday, l.lesson_number',
    [$byTeacher ? $user['id'] : $classId]
)->fetchAll();

$week = array_fill_keys(array_keys(WEEKDAYS), []);
foreach ($rows as $row) {
    $week[$row['weekday']][] = $row;
}

$title = 'Розклад';
require __DIR__ . '/includes/header.php';
child_switch($user, $student);
?>
<?php if ($isAdmin): ?>
    <nav class="tabs" aria-label="Вибір класу">
        <?php foreach ($classes as $class): ?>
            <a href="?class=<?= (int) $class['id'] ?>"<?= (int) $class['id'] === $classId ? ' class="active" aria-current="true"' : '' ?>><?= e($class['name']) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<div class="week">
    <?php foreach ($week as $day => $lessons): ?>
        <section class="panel<?= $day === (int) date('N') ? ' today' : '' ?>">
            <h2><?= WEEKDAYS[$day] ?></h2>
            <?php if (!$lessons): ?><p>Уроків немає.</p><?php endif; ?>
            <ol class="lessons">
                <?php foreach ($lessons as $lesson): ?>
                    <li value="<?= (int) $lesson['lesson_number'] ?>">
                        <strong><?= e($lesson['subject_name']) ?></strong>
                        <span><?= LESSON_TIMES[$lesson['lesson_number']] ?>, каб. <?= e($lesson['room']) ?></span>
                        <span><?= e($byTeacher ? $lesson['class_name'] : $lesson['teacher_name']) ?></span>
                        <?php if ($isAdmin): ?>
                            <form method="post" data-confirm="Видалити цей урок з розкладу?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="class_id" value="<?= $classId ?>">
                                <input type="hidden" name="id" value="<?= (int) $lesson['id'] ?>">
                                <button class="link danger">Видалити</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endforeach; ?>
</div>

<?php if ($isAdmin && $classes): ?>
    <section class="panel">
        <h2>Додати урок</h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="class_id" value="<?= $classId ?>">
            <label>День
                <select name="weekday">
                    <?php foreach (WEEKDAYS as $number => $name): ?><option value="<?= $number ?>"><?= $name ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Урок
                <select name="lesson_number">
                    <?php foreach (LESSON_TIMES as $number => $time): ?><option value="<?= $number ?>"><?= $number ?> (<?= $time ?>)</option><?php endforeach; ?>
                </select>
            </label>
            <label>Предмет
                <select name="subject_id" required>
                    <?php foreach (query('SELECT * FROM subjects ORDER BY name') as $subject): ?><option value="<?= (int) $subject['id'] ?>"><?= e($subject['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Учитель
                <select name="teacher_id" required>
                    <?php foreach (query("SELECT id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name") as $teacher): ?><option value="<?= (int) $teacher['id'] ?>"><?= e($teacher['full_name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Кабінет <input name="room" maxlength="10" required></label>
            <button>Додати урок</button>
        </form>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
