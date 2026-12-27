<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

$pdo = get_db();

$groups = $pdo->query('SELECT id, code, program, admission_year FROM groups_ref ORDER BY code ASC')->fetchAll();
$allStudents = $pdo->query(
    'SELECT s.id, s.group_id, s.last_name, s.first_name, s.middle_name, g.code AS group_code, g.program, g.admission_year
     FROM students s
     JOIN groups_ref g ON g.id = s.group_id
     ORDER BY g.code COLLATE NOCASE ASC, s.last_name COLLATE NOCASE ASC'
)->fetchAll();

if (empty($allStudents)) {
    redirect_to('index.php');
}

$studentId = isset($_REQUEST['student_id']) ? (int) $_REQUEST['student_id'] : (int) $allStudents[0]['id'];

$sStmt = $pdo->prepare(
    'SELECT s.*, g.code AS group_code, g.program, g.admission_year
     FROM students s
     JOIN groups_ref g ON g.id = s.group_id
     WHERE s.id = ?'
);
$sStmt->execute([$studentId]);
$student = $sStmt->fetch();
if (!$student) {
    $student = $allStudents[0];
    $studentId = (int) $student['id'];
}

$selectedGroupId = isset($_REQUEST['group_id']) ? (int) $_REQUEST['group_id'] : (int) $student['group_id'];
$groupStudents = array_values(array_filter(
    $allStudents,
    static fn(array $row): bool => (int) $row['group_id'] === $selectedGroupId
));
if (empty($groupStudents)) {
    $groupStudents = $allStudents;
    $selectedGroupId = (int) $student['group_id'];
}

$editId = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;
$editing = [
    'id' => 0,
    'discipline_id' => 0,
    'course_year' => calc_course_year((int) $student['admission_year'], date('Y-m-d')),
    'exam_date' => date('Y-m-d'),
    'grade' => 5,
];

if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM exams WHERE id = ? AND student_id = ?');
    $eStmt->execute([$editId, $studentId]);
    $found = $eStmt->fetch();
    if ($found) {
        $editing = $found;
    }
}

$courseYear = isset($_REQUEST['course_year'])
    ? max(1, min(6, (int) $_REQUEST['course_year']))
    : (int) $editing['course_year'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $postStudentId = (int) ($_POST['student_id'] ?? $studentId);

    $psStmt = $pdo->prepare(
        'SELECT s.*, g.program FROM students s JOIN groups_ref g ON g.id = s.group_id WHERE s.id = ?'
    );
    $psStmt->execute([$postStudentId]);
    $postStudent = $psStmt->fetch();

    if (!$postStudent) {
        redirect_to('exams.php?student_id=' . $studentId);
    }

    if ($action === 'delete') {
        $examId = (int) ($_POST['id'] ?? 0);
        $dStmt = $pdo->prepare('DELETE FROM exams WHERE id = ? AND student_id = ?');
        $dStmt->execute([$examId, $postStudentId]);
        redirect_to('exams.php?student_id=' . $postStudentId);
    }

    if ($action === 'save') {
        $examId = (int) ($_POST['id'] ?? 0);
        $disciplineId = (int) ($_POST['discipline_id'] ?? 0);
        $postCourse = max(1, min(6, (int) ($_POST['course_year'] ?? 1)));
        $examDate = trim((string) ($_POST['exam_date'] ?? ''));
        $grade = (int) ($_POST['grade'] ?? 0);

        $chk = $pdo->prepare('SELECT id FROM disciplines WHERE id = ? AND program = ? AND course_year = ?');
        $chk->execute([$disciplineId, $postStudent['program'], $postCourse]);
        $validDisc = $chk->fetch();

        if (!$validDisc || $examDate === '' || $grade < 2 || $grade > 5) {
            $error = 'Проверьте курс, дисциплину (по направлению студента), дату и оценку (2–5).';
            $editing['id'] = $examId;
            $editing['discipline_id'] = $disciplineId;
            $editing['course_year'] = $postCourse;
            $editing['exam_date'] = $examDate;
            $editing['grade'] = $grade;
            $courseYear = $postCourse;
        } else {
            if ($examId > 0) {
                $uStmt = $pdo->prepare(
                    'UPDATE exams SET discipline_id = ?, course_year = ?, exam_date = ?, grade = ?
                     WHERE id = ? AND student_id = ?'
                );
                $uStmt->execute([$disciplineId, $postCourse, $examDate, $grade, $examId, $postStudentId]);
            } else {
                $iStmt = $pdo->prepare(
                    'INSERT INTO exams (student_id, discipline_id, course_year, exam_date, grade)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $iStmt->execute([$postStudentId, $disciplineId, $postCourse, $examDate, $grade]);
            }
            redirect_to('exams.php?student_id=' . $postStudentId);
        }
    }
}

$discStmt = $pdo->prepare(
    'SELECT id, name FROM disciplines WHERE program = ? AND course_year = ? ORDER BY name ASC'
);
$discStmt->execute([$student['program'], $courseYear]);
$disciplines = $discStmt->fetchAll();

$exStmt = $pdo->prepare(
    'SELECT e.id, e.course_year, e.exam_date, e.grade, d.name AS discipline_name
     FROM exams e
     JOIN disciplines d ON d.id = e.discipline_id
     WHERE e.student_id = ?
     ORDER BY e.exam_date ASC, e.id ASC'
);
$exStmt->execute([$studentId]);
$exams = $exStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результаты экзаменов</title>
</head>
<body>
    <h1>Результаты экзаменов: <?= h(trim($student['last_name'] . ' ' . $student['first_name'] . ' ' . $student['middle_name'])) ?></h1>
    <p>
        Группа: <strong><?= h($student['group_code']) ?></strong>,
        Направление: <strong><?= h($student['program']) ?></strong> |
        <a href="index.php">К списку студентов</a>
    </p>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Дата</th>
                <th>Курс</th>
                <th>Дисциплина</th>
                <th>Оценка</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($exams)): ?>
            <tr><td colspan="5">Экзаменов пока нет.</td></tr>
        <?php else: ?>
            <?php foreach ($exams as $ex): ?>
                <tr>
                    <td><?= h($ex['exam_date']) ?></td>
                    <td><?= (int) $ex['course_year'] ?></td>
                    <td><?= h($ex['discipline_name']) ?></td>
                    <td><?= (int) $ex['grade'] ?></td>
                    <td>
                        <a href="exams.php?student_id=<?= $studentId ?>&edit_id=<?= (int) $ex['id'] ?>">Редактировать</a>
                        <form method="post" action="exams.php?student_id=<?= $studentId ?>" style="display:inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="student_id" value="<?= $studentId ?>">
                            <input type="hidden" name="id" value="<?= (int) $ex['id'] ?>">
                            <button type="submit">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <h2><?= (int) $editing['id'] > 0 ? 'Редактировать результат экзамена' : 'Добавить результат экзамена (в т.ч. задним числом)' ?></h2>

    <?php if ($error !== ''): ?>
        <p><?= h($error) ?></p>
    <?php endif; ?>

    <form method="get" action="exams.php">
        <input type="hidden" name="student_id" value="<?= $studentId ?>">
        <?php if ((int) $editing['id'] > 0): ?>
            <input type="hidden" name="edit_id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>
        <p>
            <label>
                Группа:
                <select name="group_id" onchange="this.form.submit()">
                    <?php foreach ($groups as $g): ?>
                        <option value="<?= (int) $g['id'] ?>"<?= (int) $g['id'] === $selectedGroupId ? ' selected' : '' ?>>
                            <?= h($g['code']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Курс сдачи:
                <select name="course_year" onchange="this.form.submit()">
                    <?php for ($c = 1; $c <= 6; $c++): ?>
                        <option value="<?= $c ?>"<?= $c === $courseYear ? ' selected' : '' ?>><?= $c ?> курс</option>
                    <?php endfor; ?>
                </select>
            </label>
        </p>
    </form>

    <form method="post" action="exams.php?student_id=<?= $studentId ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <input type="hidden" name="course_year" value="<?= $courseYear ?>">

        <p>
            <label>
                Студент:
                <select name="student_id" required>
                    <?php foreach ($groupStudents as $gs): ?>
                        <option value="<?= (int) $gs['id'] ?>"<?= (int) $gs['id'] === $studentId ? ' selected' : '' ?>>
                            <?= h($gs['group_code'] . ' — ' . $gs['last_name'] . ' ' . $gs['first_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>

        <p>
            <label>
                Дисциплина:
                <select name="discipline_id" required>
                    <?php if (empty($disciplines)): ?>
                        <option value="">Нет дисциплин под этот курс и направление</option>
                    <?php else: ?>
                        <?php foreach ($disciplines as $d): ?>
                            <option value="<?= (int) $d['id'] ?>"<?= (int) $d['id'] === (int) $editing['discipline_id'] ? ' selected' : '' ?>>
                                <?= h($d['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </label>
        </p>

        <p>
            <label>Дата экзамена: <input type="date" name="exam_date" value="<?= h($editing['exam_date']) ?>" required></label>
        </p>
        <p>
            <label>Оценка: <input type="number" name="grade" min="2" max="5" value="<?= (int) $editing['grade'] ?>" required></label>
        </p>

        <button type="submit">Сохранить</button>
    </form>
</body>
</html>