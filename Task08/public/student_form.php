<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

$pdo = get_db();
$groups = $pdo->query('SELECT id, code, program FROM groups_ref ORDER BY code ASC')->fetchAll();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$error = '';

$student = [
    'group_id' => (int) ($groups[0]['id'] ?? 0),
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'gender' => 'Ж',
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        redirect_to('index.php');
    }
    $student = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $student['group_id'] = (int) ($_POST['group_id'] ?? 0);
    $student['last_name'] = trim((string) ($_POST['last_name'] ?? ''));
    $student['first_name'] = trim((string) ($_POST['first_name'] ?? ''));
    $student['middle_name'] = trim((string) ($_POST['middle_name'] ?? ''));
    $gender = (string) ($_POST['gender'] ?? 'Ж');
    $student['gender'] = in_array($gender, ['М', 'Ж'], true) ? $gender : 'Ж';

    if ($student['group_id'] <= 0 || $student['last_name'] === '' || $student['first_name'] === '') {
        $error = 'Выберите группу и заполните фамилию и имя.';
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE students
                 SET group_id = ?, last_name = ?, first_name = ?, middle_name = ?, gender = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $student['group_id'],
                $student['last_name'],
                $student['first_name'],
                $student['middle_name'],
                $student['gender'],
                $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO students (group_id, last_name, first_name, middle_name, gender)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $student['group_id'],
                $student['last_name'],
                $student['first_name'],
                $student['middle_name'],
                $student['gender'],
            ]);
        }
        redirect_to('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $id > 0 ? 'Редактировать студента' : 'Добавить студента' ?></title>
</head>
<body>
    <h1><?= $id > 0 ? 'Редактировать студента' : 'Добавить студента' ?></h1>

    <?php if ($error !== ''): ?>
        <p><?= h($error) ?></p>
    <?php endif; ?>

    <form method="post" action="student_form.php<?= $id > 0 ? '?id=' . $id : '' ?>">
        <input type="hidden" name="id" value="<?= $id ?>">

        <p>
            <label>
                Группа:
                <select name="group_id" required>
                    <?php foreach ($groups as $g): ?>
                        <option value="<?= (int) $g['id'] ?>"<?= (int) $student['group_id'] === (int) $g['id'] ? ' selected' : '' ?>>
                            <?= h($g['code']) ?> (<?= h($g['program']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>

        <p>
            <label>Фамилия: <input type="text" name="last_name" value="<?= h($student['last_name']) ?>" required></label>
        </p>
        <p>
            <label>Имя: <input type="text" name="first_name" value="<?= h($student['first_name']) ?>" required></label>
        </p>
        <p>
            <label>Отчество: <input type="text" name="middle_name" value="<?= h($student['middle_name']) ?>"></label>
        </p>

        <p>
            Пол:
            <label><input type="radio" name="gender" value="М"<?= $student['gender'] === 'М' ? ' checked' : '' ?>> Мужской</label>
            <label><input type="radio" name="gender" value="Ж"<?= $student['gender'] === 'Ж' ? ' checked' : '' ?>> Женский</label>
        </p>

        <button type="submit">Сохранить</button>
        <a href="index.php">Отмена</a>
    </form>
</body>
</html>