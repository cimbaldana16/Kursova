<?php
// Зберігає одну клітинку журналу. Викликається з js/journal.js.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

function answer(int $code, string $message): void
{
    http_response_code($code);
    exit(json_encode(['message' => $message], JSON_UNESCAPED_UNICODE));
}

$user = current_user();
if (!$user || $user['role'] !== 'teacher') {
    answer(403, 'Немає доступу. Увійдіть ще раз.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf($_POST['csrf'] ?? null)) {
    answer(400, 'Оновіть сторінку і спробуйте ще раз.');
}

$studentId = (int) ($_POST['student'] ?? 0);
$subjectId = (int) ($_POST['subject'] ?? 0);
$date = $_POST['date'] ?? '';
$value = mb_strtolower(trim($_POST['value'] ?? ''));

if (!is_date($date) || $date > date('Y-m-d')) {
    answer(422, 'Неправильна дата.');
}
if ($value !== '' && $value !== 'н' && !(ctype_digit($value) && $value >= 1 && $value <= 12)) {
    answer(422, 'Дозволено числа від 1 до 12 або «н».');
}

// Учитель має вести цей предмет у класі учня саме в цей день тижня
$allowed = query(
    'SELECT 1 FROM users u JOIN lessons l ON l.class_id = u.class_id
     WHERE u.id = ? AND l.subject_id = ? AND l.teacher_id = ? AND l.weekday = ? LIMIT 1',
    [$studentId, $subjectId, $user['id'], (int) date('N', strtotime($date))]
)->fetch();
if (!$allowed) {
    answer(403, 'У вас немає цього уроку в розкладі.');
}

db()->beginTransaction();
query('DELETE FROM grades WHERE student_id = ? AND subject_id = ? AND grade_date = ?', [$studentId, $subjectId, $date]);
query('DELETE FROM absences WHERE student_id = ? AND subject_id = ? AND absence_date = ?', [$studentId, $subjectId, $date]);
if ($value === 'н') {
    query('INSERT INTO absences (student_id, subject_id, absence_date) VALUES (?, ?, ?)', [$studentId, $subjectId, $date]);
} elseif ($value !== '') {
    query('INSERT INTO grades (student_id, subject_id, teacher_id, grade_date, value) VALUES (?, ?, ?, ?, ?)',
        [$studentId, $subjectId, $user['id'], $date, (int) $value]);
}
db()->commit();
answer(200, 'Збережено.');
