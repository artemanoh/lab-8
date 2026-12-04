<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

$baseUrl = 'http://lab.vntu.org/api-server/lab8.php';
$query = http_build_query([
    'user' => 'student',
    'pass' => 'p@ssw0rd',
]);
$url = $baseUrl . '?' . $query;

/**
 * Отримує вміст за URL через cURL (з фолбеком на file_get_contents).
 */
function fetchRawJson(string $url): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);

        $body = curl_exec($ch);
        $curlErr = curl_error($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $curlErr !== '') {
            return ['ok' => false, 'error' => "Помилка cURL: {$curlErr}", 'status' => $statusCode, 'raw' => null];
        }

        return ['ok' => true, 'error' => null, 'status' => $statusCode, 'raw' => $body];
    }

    $context = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'timeout'       => 10,
            'ignore_errors' => true,
            'header'        => "Accept: application/json\r\n",
        ],
    ]);

    $body = @file_get_contents($url, false, $context);
    if ($body === false) {
        return ['ok' => false, 'error' => 'Не вдалося виконати запит через file_get_contents().', 'status' => 0, 'raw' => null];
    }

    $statusCode = 200;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $statusCode = (int)$m[1];
    }

    return ['ok' => true, 'error' => null, 'status' => $statusCode, 'raw' => $body];
}

/**
 * Рекурсивно збирає об'єкти/масиви, схожі на записи про людей, в один список.
 */
function collectPeopleRecords($node, array &$people): void
{
    if (is_object($node)) {
        $vars = get_object_vars($node);

        // Вважаємо об'єкт записом про людину, якщо є типові поля (name, surname/lastname, email, age, role тощо)
        $personKeys = ['name', 'first_name', 'firstName', 'surname', 'last_name', 'lastName', 'email', 'login', 'username'];
        $hasPersonKey = false;
        foreach ($personKeys as $key) {
            if (array_key_exists($key, $vars) && !is_array($vars[$key]) && !is_object($vars[$key])) {
                $hasPersonKey = true;
                break;
            }
        }

        if ($hasPersonKey) {
            $people[] = $vars;
            return;
        }

        foreach ($vars as $value) {
            collectPeopleRecords($value, $people);
        }
        return;
    }

    if (is_array($node)) {
        foreach ($node as $value) {
            collectPeopleRecords($value, $people);
        }
    }
}

function e($value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    if (is_array($value) || is_object($value)) {
        return htmlspecialchars(json_encode($value, JSON_UNESCAPED_UNICODE), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$response = fetchRawJson($url);
$people = [];
$decoded = null;
$parseError = null;

if ($response['ok'] && $response['raw'] !== null) {
    // Декодуємо JSON у об'єкти PHP (associative = false)
    $decoded = json_decode($response['raw'], false);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $parseError = 'Помилка декодування JSON: ' . json_last_error_msg();
    } else {
        collectPeopleRecords($decoded, $people);
    }
}

// Збираємо всі унікальні ключі полів для заголовків таблиці
$columns = [];
foreach ($people as $row) {
    foreach (array_keys($row) as $col) {
        if (!in_array($col, $columns, true)) {
            $columns[] = $col;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <title>ЛР8 — REST API та JSON</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 1000px; margin: 36px auto; padding: 0 16px; }
    nav { margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #ddd; display: flex; gap: 16px; flex-wrap: wrap; }
    .meta { background: #f5f7fa; border: 1px solid #d8dee4; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; font-size: 14px; }
    .error { background: #ffebee; border: 1px solid #c62828; color: #b71c1c; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #ccc; padding: 8px 10px; text-align: left; font-size: 14px; }
    th { background: #f0f2f5; }
    tr:nth-child(even) td { background: #fafafa; }
  </style>
</head>
<body>
  <nav>
    <a href="index.php">Основне завдання (API)</a>
    <a href="json.php">Бонус: json.php</a>
    <a href="preview.php">Бонус: preview.php</a>
  </nav>

  <h1>Лабораторна робота №8: Отримання даних через REST API</h1>

  <div class="meta">
    <strong>URL запиту:</strong> <code><?= e($url) ?></code><br>
    <strong>HTTP-статус:</strong> <?= (int)$response['status'] ?> |
    <strong>Об'єднано записів про людей:</strong> <?= count($people) ?>
  </div>

  <?php if (!$response['ok']): ?>
    <div class="error"><?= e($response['error']) ?></div>
  <?php elseif ($parseError !== null): ?>
    <div class="error">
      <?= e($parseError) ?>
      <pre><?= e(mb_substr($response['raw'], 0, 800)) ?></pre>
    </div>
  <?php elseif ($response['status'] >= 400): ?>
    <div class="error">
      Сервер повернув HTTP <?= (int)$response['status'] ?>.
      <pre><?= e(mb_substr($response['raw'], 0, 800)) ?></pre>
    </div>
  <?php endif; ?>

  <?php if (!empty($people)): ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <?php foreach ($columns as $col): ?>
            <th><?= e($col) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($people as $index => $person): ?>
          <tr>
            <td><?= $index + 1 ?></td>
            <?php foreach ($columns as $col): ?>
              <td><?= e($person[$col] ?? null) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php elseif ($response['ok'] && $parseError === null && $response['status'] < 400): ?>
    <p>Записів про людей не знайдено. Відповідь сервера:</p>
    <pre><?= e(json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
  <?php endif; ?>
</body>
</html>
