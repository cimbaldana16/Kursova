<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

$user = require_role('admin');
$id = (int) ($_POST['id'] ?? $_GET['edit'] ?? 0);
$error = '';
$form = ['login' => '', 'full_name' => '', 'role' => 'student', 'class_id' => null];
$children = [];

if ($id) {
    $form = query('SELECT * FROM users WHERE id = ?', [$id])->fetch();
    if (!$form) {
        redirect('users.php');
    }
    $children = query('SELECT student_id FROM parent_student WHERE parent_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (($_POST['action'] ?? '') === 'delete') {
        if ($id === (int) $user['id']) {
            set_flash('Не можна видалити власний обліковий запис.', 'error');
        } else {
            try {
                query('DELETE FROM users WHERE id = ?', [$id]);
                set_flash('Користувача видалено.');
            } catch (PDOException $ex) {
                // Зовнішні ключі не дають видалити вчителя, на якого посилаються уроки чи завдання
                set_flash('Користувача не можна видалити: з ним пов\'язані уроки, завдання або оголошення.', 'error');
            }
        }
        redirect('users.php');
    }

    $oldRole = $form['role'];
    $form = [
        'login' => trim($_POST['login'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'role' => $_POST['role'] ?? '',
        'class_id' => null,
    ];
    if ($form['role'] === 'student') {
        $form['class_id'] = (int) ($_POST['class_id'] ?? 0) ?: null;
    }
    $children = $form['role'] === 'parent' ? array_map('intval', $_POST['children'] ?? []) : [];
    $password = $_POST['password'] ?? '';

    if (!preg_match('/^[a-z0-9._-]{3,50}$/i', $form['login'])) {
        $error = 'Логін має містити від 3 до 50 латинських літер, цифр або знаків . _ -';
    } elseif ($form['full_name'] === '' || mb_strlen($form['full_name']) > 150 || !isset(ROLES[$form['role']])) {
        $error = 'Вкажіть прізвище, ім\'я та роль.';
    } elseif ($id && $form['role'] !== $oldRole) {
        $error = 'Роль наявного користувача змінити не можна. Створіть новий обліковий запис.';
    } elseif ($form['role'] === 'student' && !$form['class_id']) {
        $error = 'Виберіть клас для учня.';
    } elseif ((!$id || $password !== '') && strlen($password) < 8) {
        $error = 'Пароль має містити щонайменше 8 символів.';
    } elseif (query('SELECT 1 FROM users WHERE login = ? AND id <> ?', [$form['login'], $id])->fetch()) {
        $error = 'Такий логін уже зайнятий.';
    }

    if ($error === '') {
        db()->beginTransaction();
        if ($id) {
            query('UPDATE users SET login = ?, full_name = ?, class_id = ? WHERE id = ?',
                [$form['login'], $form['full_name'], $form['class_id'], $id]);
            if ($password !== '') {
                query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
        } else {
            query('INSERT INTO users (login, password_hash, full_name, role, class_id) VALUES (?, ?, ?, ?, ?)',
                [$form['login'], password_hash($password, PASSWORD_DEFAULT), $form['full_name'], $form['role'], $form['class_id']]);
            $id = (int) db()->lastInsertId();
        }
        query('DELETE FROM parent_student WHERE parent_id = ?', [$id]);
        foreach ($children as $childId) {
            query("INSERT INTO parent_student (parent_id, student_id) SELECT ?, id FROM users WHERE id = ? AND role = 'student'",
                [$id, $childId]);
        }
        db()->commit();
        set_flash('Дані користувача збережено.');
        redirect('users.php');
    }
}

// Пошук і фільтр списку
$search = trim($_GET['q'] ?? '');
$roleFilter = isset(ROLES[$_GET['role'] ?? '']) ? $_GET['role'] : '';
$users = query(
    "SELECT u.*, c.name AS class_name FROM users u LEFT JOIN classes c ON c.id = u.class_id
     WHERE (u.full_name LIKE ? OR u.login LIKE ?) AND (? = '' OR u.role = ?)
     ORDER BY u.role, c.name, u.full_name",
    ["%$search%", "%$search%", $roleFilter, $roleFilter]
)->fetchAll();
$students = query(
    "SELECT u.id, u.full_name, c.name AS class_name FROM users u LEFT JOIN classes c ON c.id = u.class_id
     WHERE u.role = 'student' ORDER BY c.name, u.full_name"
)->fetchAll();

$title = 'Користувачі';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h2><?= $id ? 'Редагування користувача' : 'Новий користувач' ?></h2>
    <?php if ($error): ?><p class="message error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="users.php" class="form-grid" id="user-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <label>Прізвище та ім'я <input name="full_name" value="<?= e($form['full_name']) ?>" maxlength="150" required></label>
        <label>Логін <input name="login" value="<?= e($form['login']) ?>" autocomplete="off" required></label>
        <label><?= $id ? 'Новий пароль (якщо треба змінити)' : 'Пароль' ?>
            <input type="password" name="password" minlength="8" autocomplete="new-password"<?= $id ? '' : ' required' ?>>
        </label>
        <label>Роль
            <select name="role">
                <?php foreach (ROLES as $role => $name): ?>
                    <?php if (!$id || $role === $form['role']): ?>
                        <option value="<?= $role ?>"<?= $role === $form['role'] ? ' selected' : '' ?>><?= $name ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </label>
        <label data-for-role="student">Клас
            <select name="class_id">
                <?php foreach (all_classes() as $class): ?>
                    <option value="<?= (int) $class['id'] ?>"<?= (int) $class['id'] === (int) $form['class_id'] ? ' selected' : '' ?>><?= e($class['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label data-for-role="parent">Діти (кілька: з клавішею Ctrl)
            <select name="children[]" multiple size="6">
                <?php foreach ($students as $item): ?>
                    <option value="<?= (int) $item['id'] ?>"<?= in_array((int) $item['id'], array_map('intval', $children), true) ? ' selected' : '' ?>><?= e($item['class_name']) ?>, <?= e($item['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="form-actions">
            <button><?= $id ? 'Зберегти' : 'Створити' ?></button>
            <?php if ($id): ?><a href="users.php">Скасувати</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="panel">
    <h2>Список користувачів</h2>
    <form class="filters">
        <label>Пошук <input type="search" name="q" value="<?= e($search) ?>" placeholder="Ім'я або логін"></label>
        <label>Роль
            <select name="role">
                <option value="">Усі</option>
                <?php foreach (ROLES as $role => $name): ?><option value="<?= $role ?>"<?= $role === $roleFilter ? ' selected' : '' ?>><?= $name ?></option><?php endforeach; ?>
            </select>
        </label>
        <button>Знайти</button>
    </form>
    <?php if (!$users): ?><p>Нікого не знайдено.</p><?php else: ?>
    <div class="table-scroll">
        <table>
            <thead><tr><th scope="col">Прізвище та ім'я</th><th scope="col">Логін</th><th scope="col">Роль</th><th scope="col">Клас</th><th scope="col">Дії</th></tr></thead>
            <tbody>
            <?php foreach ($users as $row): ?>
                <tr>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= e($row['login']) ?></td>
                    <td><?= ROLES[$row['role']] ?></td>
                    <td><?= e($row['class_name']) ?></td>
                    <td class="actions">
                        <a href="?edit=<?= (int) $row['id'] ?>">Редагувати</a>
                        <?php if ($row['id'] !== $user['id']): ?>
                            <form method="post" action="users.php" data-confirm="Видалити користувача? Оцінки й пропуски учня теж буде видалено.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button class="link danger">Видалити</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php';
