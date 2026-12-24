<?php
const WEEKDAYS = [1 => 'Понеділок', 'Вівторок', 'Середа', 'Четвер', 'П\'ятниця'];
const LESSON_TIMES = [
    1 => '08:30-09:15', '09:25-10:10', '10:30-11:15', '11:35-12:20',
    '12:30-13:15', '13:25-14:10', '14:20-15:05', '15:15-16:00',
];

// Екранує текст перед виведенням у HTML
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function format_date(string $date): string
{
    return date('d.m.Y', strtotime($date));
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

// Пари «клас + предмет», які веде вчитель. Беруться з розкладу.
function teacher_courses(int $teacherId): array
{
    return query(
        'SELECT DISTINCT l.class_id, l.subject_id, c.name AS class_name, s.name AS subject_name
         FROM lessons l
         JOIN classes c ON c.id = l.class_id
         JOIN subjects s ON s.id = l.subject_id
         WHERE l.teacher_id = ?
         ORDER BY s.name, c.name',
        [$teacherId]
    )->fetchAll();
}

function teaches(int $teacherId, int $classId, int $subjectId): bool
{
    return (bool) query(
        'SELECT 1 FROM lessons WHERE teacher_id = ? AND class_id = ? AND subject_id = ? LIMIT 1',
        [$teacherId, $classId, $subjectId]
    )->fetch();
}
