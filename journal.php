<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

$user = require_role('teacher');
$courses = teacher_courses((int) $user['id']);

// Вибраний журнал передається як «клас-предмет», наприклад 1-3
[$classId, $subjectId] = array_map('intval', explode('-', ($_GET['course'] ?? '') . '-0'));
if (!teaches((int) $user['id'], $classId, $subjectId)) {
    $classId = (int) ($courses[0]['class_id'] ?? 0);
    $subjectId = (int) ($courses[0]['subject_id'] ?? 0);
}

$month = $_GET['month'] ?? '';
if (!is_date($month . '-01')) {
    $month = date('Y-m');
}
$first = $month . '-01';
$last = date('Y-m-t', strtotime($first));

$students = query(
    "SELECT id, full_name FROM users WHERE role = 'student' AND class_id = ? ORDER BY full_name",
    [$classId]
)->fetchAll();

// Дати уроків у місяці визначаються за днями тижня з розкладу
$weekdays = query(
    'SELECT DISTINCT weekday FROM lessons WHERE class_id = ? AND subject_id = ?',
    [$classId, $subjectId]
)->fetchAll(PDO::FETCH_COLUMN);
$dates = [];
for ($day = $first; $day <= $last; $day = date('Y-m-d', strtotime($day . ' +1 day'))) {
    if (in_array((int) date('N', strtotime($day)), array_map('intval', $weekdays), true)) {
        $dates[] = $day;
    }
}

$cells = [];
$params = [$subjectId, $classId, $first, $last];
$grades = query(
    'SELECT g.student_id, g.grade_date AS day, g.value FROM grades g JOIN users u ON u.id = g.student_id
     WHERE g.subject_id = ? AND u.class_id = ? AND g.grade_date BETWEEN ? AND ?',
    $params
);
foreach ($grades as $row) {
    $cells[$row['student_id']][$row['day']] = $row['value'];
}
$absences = query(
    'SELECT a.student_id, a.absence_date AS day FROM absences a JOIN users u ON u.id = a.student_id
     WHERE a.subject_id = ? AND u.class_id = ? AND a.absence_date BETWEEN ? AND ?',
    $params
);
foreach ($absences as $row) {
    $cells[$row['student_id']][$row['day']] = 'н';
}

$title = 'Журнал';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$courses): ?>
    <p>У розкладі ще немає ваших уроків.</p>
<?php else: ?>
    <form class="filters" data-autosubmit>
        <label>Предмет і клас
            <select name="course">
                <?php foreach ($courses as $course): ?>
                    <option value="<?= $course['class_id'] . '-' . $course['subject_id'] ?>"<?= (int) $course['class_id'] === $classId && (int) $course['subject_id'] === $subjectId ? ' selected' : '' ?>><?= e($course['subject_name']) ?>, <?= e($course['class_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Місяць <input type="month" name="month" value="<?= e($month) ?>" required></label>
        <button>Показати</button>
    </form>

    <p>Введіть оцінку від 1 до 12 або «н», якщо учень був відсутній. Порожня клітинка видаляє запис. Зміни зберігаються одразу.</p>
    <p class="save-status" role="status" aria-live="polite"></p>

    <div class="table-scroll">
        <table class="journal" data-subject="<?= $subjectId ?>">
            <thead>
            <tr>
                <th scope="col">Учень</th>
                <?php foreach ($dates as $date): ?><th scope="col"><?= date('d.m', strtotime($date)) ?></th><?php endforeach; ?>
                <th scope="col">Середній</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $student): ?>
                <tr data-student="<?= (int) $student['id'] ?>">
                    <th scope="row"><?= e($student['full_name']) ?></th>
                    <?php foreach ($dates as $date): ?>
                        <td><input value="<?= e($cells[$student['id']][$date] ?? '') ?>" data-date="<?= $date ?>" maxlength="2" autocomplete="off"
                                   aria-label="<?= e($student['full_name']) ?>, <?= date('d.m', strtotime($date)) ?>"<?= $date > date('Y-m-d') ? ' disabled' : '' ?>></td>
                    <?php endforeach; ?>
                    <td class="average"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <script src="js/journal.js"></script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
