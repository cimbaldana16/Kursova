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

// Перевіряє, що рядок є справжньою датою у форматі РРРР-ММ-ДД
function is_date(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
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

// Діти, прив'язані до облікового запису батьків
function parent_children(int $parentId): array
{
    return query(
        'SELECT u.*, c.name AS class_name
         FROM parent_student ps
         JOIN users u ON u.id = ps.student_id
         LEFT JOIN classes c ON c.id = u.class_id
         WHERE ps.parent_id = ?
         ORDER BY u.full_name',
        [$parentId]
    )->fetchAll();
}

// Учень, дані якого показуємо: сам учень або вибрана дитина для батьків
function viewed_student(array $user): ?array
{
    if ($user['role'] === 'student') {
        return $user;
    }
    if ($user['role'] !== 'parent') {
        return null;
    }

    $children = parent_children((int) $user['id']);
    $wanted = (int) ($_GET['student'] ?? 0);
    foreach ($children as $child) {
        if ((int) $child['id'] === $wanted) {
            return $child;
        }
    }
    return $children[0] ?? null;
}

// Перемикач між дітьми, якщо їх кілька
function child_switch(array $user, ?array $student): void
{
    if ($user['role'] !== 'parent' || !$student) {
        return;
    }
    echo '<nav class="tabs" aria-label="Вибір дитини">';
    foreach (parent_children((int) $user['id']) as $child) {
        $active = $child['id'] === $student['id'] ? ' class="active" aria-current="true"' : '';
        echo '<a' . $active . ' href="?student=' . (int) $child['id'] . '">'
            . e($child['full_name']) . ', ' . e($child['class_name']) . '</a>';
    }
    echo '</nav>';
}
