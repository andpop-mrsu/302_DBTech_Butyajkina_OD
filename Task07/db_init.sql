PRAGMA foreign_keys = ON;

-- 1. Направления подготовки
CREATE TABLE directions (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    code TEXT UNIQUE
);

-- 2. Дисциплины
CREATE TABLE disciplines (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- 3. Учебный план (какая дисциплина на каком курсе и сколько часов)
CREATE TABLE curriculum (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    direction_id    INTEGER NOT NULL REFERENCES directions(id),
    discipline_id   INTEGER NOT NULL REFERENCES disciplines(id),
    course_number   INTEGER NOT NULL CHECK (course_number BETWEEN 1 AND 5),
    total_hours     INTEGER NOT NULL CHECK (total_hours > 0),
    attestation_type TEXT NOT NULL CHECK (attestation_type IN ('экзамен', 'зачет')),
    UNIQUE(direction_id, discipline_id, course_number)
);

-- 4. Студенты (анкетные данные)
CREATE TABLE students (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    last_name     TEXT NOT NULL,
    first_name    TEXT NOT NULL,
    middle_name   TEXT,
    birth_date    TEXT NOT NULL,
    gender        TEXT NOT NULL CHECK (gender IN ('М', 'Ж'))
);

-- 5. Группы (привязаны к году набора, чтобы не менялись при смене года)
CREATE TABLE groups (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL, -- например, "303"
    direction_id  INTEGER NOT NULL REFERENCES directions(id),
    enrollment_year INTEGER NOT NULL, -- год поступления, например 2020
    UNIQUE(name, direction_id, enrollment_year)
);

-- 6. История обучения (перевод студентов по годам)
CREATE TABLE student_enrollments (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id    INTEGER NOT NULL REFERENCES students(id),
    group_id      INTEGER NOT NULL REFERENCES groups(id),
    academic_year TEXT NOT NULL -- например, "2020/2021"
);

-- 7. Ведомости (оценки и баллы)
CREATE TABLE grades (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    enrollment_id       INTEGER NOT NULL REFERENCES student_enrollments(id),
    curriculum_id       INTEGER NOT NULL REFERENCES curriculum(id),
    grade               INTEGER CHECK (grade BETWEEN 2 AND 5), -- NULL, если не сдал
    points              REAL CHECK (points >= 0),
    exam_date           TEXT DEFAULT (date('now')),
    -- Для зачетов оценка может быть NULL, но баллы есть
    CHECK (grade IS NOT NULL OR points IS NOT NULL)
);

-- ===================== ТЕСТОВЫЕ ДАННЫЕ =====================

INSERT INTO directions (name, code) VALUES 
('Прикладная математика и информатика', '01.03.02'),
('Информатика и вычислительная техника', '09.03.01');

INSERT INTO disciplines (name) VALUES 
('Математический анализ'), 
('Программирование'), 
('Базы данных'), 
('Физика');

INSERT INTO curriculum (direction_id, discipline_id, course_number, total_hours, attestation_type) VALUES
(1, 1, 1, 144, 'экзамен'), -- Матан на 1 курсе ПМИ
(1, 2, 1, 108, 'экзамен'), -- Программирование на 1 курсе ПМИ
(1, 3, 3, 108, 'экзамен'), -- БД на 3 курсе ПМИ
(1, 4, 2, 72, 'зачет'),    -- Физика на 2 курсе ПМИ
(2, 2, 1, 144, 'экзамен'); -- Программирование на 1 курсе ИВТ

INSERT INTO students (last_name, first_name, middle_name, birth_date, gender) VALUES
('Иванов', 'Иван', 'Иванович', '2002-05-15', 'М'),
('Петрова', 'Анна', 'Сергеевна', '2002-08-20', 'Ж'),
('Сидоров', 'Олег', 'Павлович', '2002-11-01', 'М'),
('Кузнецова', 'Мария', 'Львовна', '2002-03-10', 'Ж');

INSERT INTO groups (name, direction_id, enrollment_year) VALUES
('303', 1, 2020),
('403', 1, 2020), -- Та же группа, но перешли на 4 курс
('301', 2, 2020);

INSERT INTO student_enrollments (student_id, group_id, academic_year) VALUES
(1, 1, '2020/2021'), (2, 1, '2020/2021'), (3, 1, '2020/2021'),
(4, 3, '2020/2021'),
-- На следующий год они переходят в 403
(1, 2, '2021/2022'), (2, 2, '2021/2022'), (3, 2, '2021/2022');

INSERT INTO grades (enrollment_id, curriculum_id, grade, points, exam_date) VALUES
-- Иванов сдал Матан на 5 (2020/2021)
(1, 1, 5, 90.5, '2021-01-15'),
-- Петрова сдала Матан на 4
(2, 1, 4, 75.0, '2021-01-16'),
-- Сидоров сдал Матан на 3
(3, 1, 3, 60.0, '2021-01-17'),
-- Кузнецова (ИВТ) сдала Программирование на 5
(4, 5, 5, 95.0, '2021-01-20'),
-- Иванов сдал Программирование на 5
(1, 2, 5, 88.0, '2021-06-10');