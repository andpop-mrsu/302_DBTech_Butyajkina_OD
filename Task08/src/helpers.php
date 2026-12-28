<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect_to(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function calc_course_year(int $admissionYear, string $examDate): int
{
    $year = (int) substr($examDate, 0, 4);
    $month = (int) substr($examDate, 5, 2);
    if ($year <= 0) {
        return 1;
    }
    $academicStart = $month >= 9 ? $year : $year - 1;
    $course = $academicStart - $admissionYear + 1;
    return max(1, min(6, $course));
}