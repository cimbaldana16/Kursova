<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

$user = require_role();
$student = viewed_student($user);
$weekday = (int) date('N');

$news = query('SELECT * FROM announcements ORDER BY created_at DESC, id DESC LIMIT 3')->fetchAll();

// Уроки на сьогодні: для вчителя за вчителем, для учня й батьків за класом
$today = [];
if ($user['role'] !== 'admin') {
    $byTeacher = $user['role'] === 'teacher';
    $today = query(
        'SELECT l.*, s.name AS subject_name, c.name AS class_name
         FROM lessons l
         JOIN subjects s ON s.id = l.subject_id
         JOIN classes c ON c.id = l.class_id
         WHERE l.weekday = ? AND ' . ($byTeacher ? 'l.teacher_id' : 'l.class_id') . ' = ?
         ORDER BY l.lesson_number',
        [$weekday, $byTeacher ? $user['id'] : ($student['class_id'] ?? 0)]
    )->fetchAll();
}

$chartTitles = [
    'admin' => 'Середній бал за класами',
    'teacher' => 'Середній бал у моїх класах',
    'student' => 'Мій середній бал за предметами',
    'parent' => 'Середній бал за предметами',
];

$title = 'Головна';
require __DIR__ . '/includes/header.php';
child_switch($user, $student);
?>
<?php if ($user['role'] === 'admin'):
    $counts = query(
        "SELECT SUM(role = 'student') AS students, SUM(role = 'teacher') AS teachers,
                (SELECT COUNT(*) FROM classes) AS classes, (SELECT COUNT(*) FROM subjects) AS subjects
         FROM users"
    )->fetch();
    ?>
    <dl class="counters">
        <div><dt>Учнів</dt><dd><?= (int) $counts['students'] ?></dd></div>
        <div><dt>Учителів</dt><dd><?= (int) $counts['teachers'] ?></dd></div>
        <div><dt>Класів</dt><dd><?= (int) $counts['classes'] ?></dd></div>
        <div><dt>Предметів</dt><dd><?= (int) $counts['subjects'] ?></dd></div>
    </dl>
<?php endif; ?>

<div class="columns">
    <section class="panel">
        <h2><?= $chartTitles[$user['role']] ?></h2>
        <div class="chart" data-url="api/stats.php<?= $student ? '?student=' . (int) $student['id'] : '' ?>">Завантаження...</div>
    </section>

    <div>
        <?php if ($user['role'] !== 'admin'): ?>
            <section class="panel">
                <h2>Сьогодні, <?= date('d.m') ?></h2>
                <?php if ($today): ?>
                    <ol class="lessons">
                        <?php foreach ($today as $lesson): ?>
                            <li value="<?= (int) $lesson['lesson_number'] ?>">
                                <strong><?= e($lesson['subject_name']) ?></strong>
                                <span><?= LESSON_TIMES[$lesson['lesson_number']] ?>, каб. <?= e($lesson['room']) ?><?= $user['role'] === 'teacher' ? ', ' . e($lesson['class_name']) : '' ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <p>Сьогодні уроків немає.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="panel">
            <h2>Останні оголошення</h2>
            <?php foreach ($news as $item): ?>
                <article class="news">
                    <h3><?= e($item['title']) ?></h3>
                    <time><?= format_date($item['created_at']) ?></time>
                    <p><?= nl2br(e($item['body'])) ?></p>
                </article>
            <?php endforeach; ?>
            <?php if (!$news): ?><p>Оголошень поки немає.</p><?php endif; ?>
        </section>
    </div>
</div>
<script src="js/chart.js"></script>
<?php require __DIR__ . '/includes/footer.php';
