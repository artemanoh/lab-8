<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$submissionsDir = __DIR__ . '/submissions';

/**
 * Парсить один текстовий файл анкети (формат "поле: значення" або "поле = значення").
 */
function parseTxtSurvey(string $filePath): ?array
{
    $content = @file_get_contents($filePath);
    if ($content === false) {
        return null;
    }

    $lines = preg_split('/\r?\n/', $content);
    $rawFields = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (preg_match('/^([a-zA-Z0-9_\-а-яА-ЯіїєґІЇЄҐ\s]+?)\s*[:=]\s*(.+)$/u', $line, $m)) {
            $key = mb_strtolower(trim($m[1]));
            $rawFields[$key] = trim($m[2]);
        }
    }

    if (empty($rawFields)) {
        return null;
    }

    $name  = $rawFields['name'] ?? $rawFields["ім'я"] ?? $rawFields['respondent'] ?? '';
    $email = $rawFields['email'] ?? $rawFields['пошта'] ?? '';

    $answers = [];
    foreach ($rawFields as $k => $v) {
        if (in_array($k, ['name', "ім'я", 'respondent', 'email', 'пошта'], true)) {
            continue;
        }
        $answers[$k] = $v;
    }

    return [
        'source_file' => basename($filePath),
        'name'        => $name,
        'email'       => $email,
        'answers'     => $answers,
    ];
}

/**
 * Парсить JSON-файл анкети.
 */
function parseJsonSurvey(string $filePath): ?array
{
    $content = @file_get_contents($filePath);
    if ($content === false) {
        return null;
    }

    $data = json_decode($content, true);
    if (!is_array($data)) {
        return null;
    }

    $name  = (string)($data['name'] ?? $data['respondent'] ?? '');
    $email = (string)($data['email'] ?? '');
    $answers = $data['answers'] ?? array_diff_key($data, array_flip(['name', 'respondent', 'email']));

    return [
        'source_file' => basename($filePath),
        'name'        => $name,
        'email'       => $email,
        'answers'     => $answers,
    ];
}

$surveys = [];

if (is_dir($submissionsDir)) {
    $files = glob($submissionsDir . '/*.{txt,json}', GLOB_BRACE) ?: [];
    sort($files);

    foreach ($files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $parsed = ($ext === 'json') ? parseJsonSurvey($file) : parseTxtSurvey($file);
        if ($parsed !== null) {
            $surveys[] = $parsed;
        }
    }
}

// Якщо папка порожня або ще немає файлів з ЛР6 — додаємо демонстраційні записи, щоб JSON не був порожнім
if (empty($surveys)) {
    $surveys = [
        [
            'source_file' => 'demo_1.txt',
            'name'        => 'Марія Шевченко',
            'email'       => 'maria.shevchenko@example.com',
            'answers'     => [
                'rating'  => 5,
                'comment' => 'Зручний інтерфейс та зрозумілі завдання.',
            ],
        ],
        [
            'source_file' => 'demo_2.txt',
            'name'        => 'Дмитро Бондар',
            'email'       => 'dmytro.bondar@example.com',
            'answers'     => [
                'rating'  => 4,
                'comment' => 'Цікаво працювати з JSON і REST.',
            ],
        ],
    ];
}

echo json_encode([
    'count'   => count($surveys),
    'surveys' => $surveys,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
