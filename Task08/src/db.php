<?php
declare(strict_types=1);

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dataDir = __DIR__ . '/../data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0777, true);
    }

    $pdo = new PDO('sqlite:' . $dataDir . '/university.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA foreign_keys = ON;');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS groups_ref (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            program TEXT NOT NULL,
            admission_year INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            group_id INTEGER NOT NULL REFERENCES groups_ref(id) ON DELETE RESTRICT,
            last_name TEXT NOT NULL,
            first_name TEXT NOT NULL,
            middle_name TEXT NOT NULL DEFAULT "",
            gender TEXT NOT NULL CHECK(gender IN ("М", "Ж"))
        );
        CREATE TABLE IF NOT EXISTS disciplines (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            program TEXT NOT NULL,
            course_year INTEGER NOT NULL,
            name TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS exams (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
            discipline_id INTEGER NOT NULL REFERENCES disciplines(id) ON DELETE RESTRICT,
            course_year INTEGER NOT NULL,
            exam_date TEXT NOT NULL,
            grade INTEGER NOT NULL CHECK(grade BETWEEN 2 AND 5)
        );'
    );

    $groupCount = (int) $pdo->query('SELECT COUNT(*) FROM groups_ref')->fetchColumn();
    if ($groupCount === 0) {
        $gStmt = $pdo->prepare(
            'INSERT INTO groups_ref (code, program, admission_year) VALUES (?, ?, ?)'
        );
        $gStmt->execute(['302-ИТ', 'Прикладная информатика', 2024]);
        $g1 = (int) $pdo->lastInsertId();

        $gStmt->execute(['301-ПМ', 'Математика и компьютерные науки', 2024]);
        $g2 = (int) $pdo->lastInsertId();

        $gStmt->execute(['204-ИТ', 'Прикладная информатика', 2025]);
        $g3 = (int) $pdo->lastInsertId();

        $dStmt = $pdo->prepare(
            'INSERT INTO disciplines (program, course_year, name) VALUES (?, ?, ?)'
        );
        $disciplines = [
            ['Прикладная информатика', 1, 'Основы программирования'],
            ['Прикладная информатика', 1, 'Линейная алгебра'],
            ['Прикладная информатика', 2, 'Структуры данных и алгоритмы'],
            ['Прикладная информатика', 2, 'Операционные системы'],
            ['Прикладная информатика', 3, 'Технологии баз данных'],
            ['Прикладная информатика', 3, 'Веб-разработка'],
            ['Математика и компьютерные науки', 1, 'Математический анализ'],
            ['Математика и компьютерные науки', 2, 'Дискретная математика'],
            ['Математика и компьютерные науки', 3, 'Теория вероятностей'],
        ];
        foreach ($disciplines as $row) {
            $dStmt->execute($row);
        }

        $sStmt = $pdo->prepare(
            'INSERT INTO students (group_id, last_name, first_name, middle_name, gender) VALUES (?, ?, ?, ?, ?)'
        );
        $sStmt->execute([$g1, 'Морозова', 'Алина', 'Дмитриевна', 'Ж']);
        $st1 = (int) $pdo->lastInsertId();

        $sStmt->execute([$g1, 'Белов', 'Илья', 'Сергеевич', 'М']);
        $st2 = (int) $pdo->lastInsertId();

        $sStmt->execute([$g2, 'Орлова', 'Мария', 'Павловна', 'Ж']);
        $st3 = (int) $pdo->lastInsertId();

        $disc1 = (int) $pdo->query(
            'SELECT id FROM disciplines WHERE program = "Прикладная информатика" AND course_year = 1 LIMIT 1'
        )->fetchColumn();
        $disc3 = (int) $pdo->query(
            'SELECT id FROM disciplines WHERE program = "Прикладная информатика" AND course_year = 3 LIMIT 1'
        )->fetchColumn();
        $discM1 = (int) $pdo->query(
            'SELECT id FROM disciplines WHERE program = "Математика и компьютерные науки" AND course_year = 1 LIMIT 1'
        )->fetchColumn();

        $eStmt = $pdo->prepare(
            'INSERT INTO exams (student_id, discipline_id, course_year, exam_date, grade) VALUES (?, ?, ?, ?, ?)'
        );
        if ($disc1 > 0) {
            $eStmt->execute([$st1, $disc1, 1, '2025-01-20', 5]);
            $eStmt->execute([$st2, $disc1, 1, '2025-01-22', 4]);
        }
        if ($disc3 > 0) {
            $eStmt->execute([$st1, $disc3, 3, '2026-12-24', 5]);
        }
        if ($discM1 > 0) {
            $eStmt->execute([$st3, $discM1, 1, '2025-01-18', 4]);
        }
    }

    return $pdo;
}