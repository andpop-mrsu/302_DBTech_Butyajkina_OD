<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

$pdo = get_db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId = (int) ($_POST['id'] ?? 0);
    if ($postId > 0) {
        $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
        $stmt->execute([$postId]);
    }
    redirect_to('index.php');
}

$stmt = $pdo->prepare(
    'SELECT s.id, s.last_name, s.first_name, s.middle_name, g.code AS group_code
     FROM students s
     JOIN groups_ref g ON g.id = s.group_id
     WHERE s.id = ?'
);
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    redirect_to('index.php');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление студента</title>
</head>
<body>
    <h1>Удалить запись о студенте?</h1>
    <p>
        <?= h($student['group_code']) ?> —
        <?= h(trim($student['last_name'] . ' ' . $student['first_name'] . ' ' . $student['middle_name'])) ?>
    </p>

    <form method="post" action="student_delete.php">
        <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
        <button type="submit">Удалить</button>
        <a href="index.php">Отмена</a>
    </form>
</body>
</html>