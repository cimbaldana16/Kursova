<?php
// Повертає дані для діаграми на головній сторінці: [{"label": "...", "value": 8.4}, ...]
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
$user = current_user();
if (!$user) {
    http_response_code(401);
    exit('[]');
}

if ($user['role'] === 'admin') {
    $rows = query(
        'SELECT c.name AS label, ROUND(AVG(g.value), 1) AS value
         FROM grades g JOIN users u ON u.id = g.student_id JOIN classes c ON c.id = u.class_id
         GROUP BY c.id, c.name ORDER BY CAST(c.name AS UNSIGNED), c.name'
    );
} elseif ($user['role'] === 'teacher') {
    $rows = query(
        "SELECT CONCAT(s.name, ', ', c.name) AS label, ROUND(AVG(g.value), 1) AS value
         FROM grades g JOIN users u ON u.id = g.student_id
         JOIN classes c ON c.id = u.class_id JOIN subjects s ON s.id = g.subject_id
         WHERE g.teacher_id = ? GROUP BY s.id, s.name, c.id, c.name ORDER BY s.name, c.name",
        [$user['id']]
    );
} else {
    $student = viewed_student($user);
    $rows = query(
        'SELECT s.name AS label, ROUND(AVG(g.value), 1) AS value
         FROM grades g JOIN subjects s ON s.id = g.subject_id
         WHERE g.student_id = ? GROUP BY s.id, s.name ORDER BY s.name',
        [$student['id'] ?? 0]
    );
}

$result = [];
foreach ($rows as $row) {
    $result[] = ['label' => $row['label'], 'value' => (float) $row['value']];
}
echo json_encode($result, JSON_UNESCAPED_UNICODE);
