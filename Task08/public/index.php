<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

$pdo = get_db();

$groups = $pdo->query('SELECT id, code, program FROM groups_ref ORDER BY code ASC')->fetchAll();

$groupFilter = isset($_GET['group_id']) ? (int) $_GET['group_id'] : 0;

if ($groupFilter > 0) {
    $stmt = $pdo->prepare(
        'SELECT s.id, s.last_name, s.first_name, s.middle_name, s.gender,
                g.id AS group_id, g.code AS group_code, g.program
         FROM students s
         JOIN groups_ref g ON g.id = s.group_id
         WHERE s.group_id = ?
         ORDER BY g.code COLLATE NOCASE ASC, s.last_name COLLATE NOCASE ASC, s.first_name COLLATE NOCASE ASC'
    );
    $stmt->execute([$groupFilter]);
} else {
    $stmt = $pdo->query(
        'SELECT s.id, s.last_name, s.first_name, s.middle_name, s.gender,
                g.id AS group_id, g.code AS group_code, g.program
         FROM students s
         JOIN groups_ref g ON g.id = s.group_id
         ORDER BY g.code COLLATE NOCASE ASC, s.last_name COLLATE NOCASE ASC, s.first_name COLLATE NOCASE ASC'
    );
}
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Студенты и экзамены</title>
</head>
<body>
    <h1>Список студентов</h1>

    <form method="get" action="index.php">
        <label>
            Группа:
            <select name="group_id" onchange="this.form.submit()">
                <option value="0">Все группы</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= (int) $g['id'] ?>"<?= $groupFilter === (int) $g['id'] ? ' selected' : '' ?>>
                        <?= h($g['code']) ?> (<?= h($g['program']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <noscript><button type="submit">Фильтровать</button></noscript>
    </form>

    <br>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Группа</th>
                <th>ФИО</th>
                <th>Пол</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($students)): ?>
            <tr>
                <td colspan="4">Студентов не найдено.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($students as $st): ?>
                <tr>
                    <td><?= h($st['group_code']) ?></td>
                    <td><?= h(trim($st['last_name'] . ' ' . $st['first_name'] . ' ' . $st['middle_name'])) ?></td>
                    <td><?= h($st['gender']) ?></td>
                    <td>
                        <a href="student_form.php?id=<?= (int) $st['id'] ?>">Редактировать</a>
                        <a href="student_delete.php?id=<?= (int) $st['id'] ?>">Удалить</a>
                        <a href="exams.php?student_id=<?= (int) $st['id'] ?>">Результаты экзаменов</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <p>
        <a href="student_form.php">Добавить</a>
    </p>
</body>
</html>