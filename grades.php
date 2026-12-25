<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

$user = require_role('student', 'parent');
$student = viewed_student($user);
$studentId = (int) ($student['id'] ?? 0);

$subjects = [];
$rows = query(
    'SELECT s.name, g.value, g.grade_date FROM grades g JOIN subjects s ON s.id = g.subject_id
     WHERE g.student_id = ? ORDER BY s.name, g.grade_date',
    [$studentId]
);
foreach ($rows as $row) {
    $subjects[$row['name']][] = $row;
}
$absences = query(
    'SELECT s.name, a.absence_date FROM absences a JOIN subjects s ON s.id = a.subject_id
     WHERE a.student_id = ? ORDER BY a.absence_date DESC',
    [$studentId]
)->fetchAll();

$title = 'Оцінки';
require __DIR__ . '/includes/header.php';
child_switch($user, $student);
?>
<?php if (!$student): ?>
    <p>До вашого облікового запису ще не прив'язано учня. Зверніться до адміністратора.</p>
<?php else: ?>
    <section class="panel">
        <h2>Оцінки за предметами</h2>
        <?php if (!$subjects): ?><p>Оцінок поки немає.</p><?php else: ?>
            <table class="grades">
                <thead><tr><th scope="col">Предмет</th><th scope="col">Оцінки</th><th scope="col">Середній</th></tr></thead>
                <tbody>
                <?php foreach ($subjects as $name => $grades): ?>
                    <tr>
                        <th scope="row"><?= e($name) ?></th>
                        <td>
                            <?php foreach ($grades as $grade): ?>
                                <span class="grade"><?= (int) $grade['value'] ?><small><?= date('d.m', strtotime($grade['grade_date'])) ?></small></span>
                            <?php endforeach; ?>
                        </td>
                        <td class="average"><?= number_format(array_sum(array_column($grades, 'value')) / count($grades), 1) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>Пропущені уроки: <?= count($absences) ?></h2>
        <?php if ($absences): ?>
            <ul class="plain">
                <?php foreach ($absences as $absence): ?><li><?= format_date($absence['absence_date']) ?>, <?= e($absence['name']) ?></li><?php endforeach; ?>
            </ul>
        <?php else: ?><p>Пропусків немає.</p><?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
