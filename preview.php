<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
// Фолбек для однопоточного встроенного сервера php -S
if (!$res['ok']) {
    ob_start();
    include __DIR__ . '/json.php';
    $localRaw = ob_get_clean();
    header('Content-Type: text/html; charset=utf-8');
    if ($localRaw !== false && $localRaw !== '') {
        $res = ['ok' => true, 'error' => null, 'code' => 200, 'raw' => $localRaw];
    }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$jsonEndpoint = "{$scheme}://{$host}{$dir}/json.php";

function fetchJsonEndpoint(string $url): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 2,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($body === false || $err !== '') {
            return ['ok' => false, 'error' => "Помилка cURL: {$err}", 'code' => $code, 'raw' => null];
        }
        return ['ok' => true, 'error' => null, 'code' => $code, 'raw' => $body];
    }

    $body = @file_get_contents($url);
    if ($body === false) {
        return ['ok' => false, 'error' => 'Не вдалося отримати дані через file_get_contents().', 'code' => 0, 'raw' => null];
    }
    return ['ok' => true, 'error' => null, 'code' => 200, 'raw' => $body];
}

function h($val): string
{
    if ($val === null || $val === '') {
        return '—';
    }
    if (is_array($val) || is_object($val)) {
        return htmlspecialchars(json_encode($val, JSON_UNESCAPED_UNICODE), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$res = fetchJsonEndpoint($jsonEndpoint);
$surveys = [];
$errMsg = null;

// Фолбек для однопоточного встроенного сервера php -S
if (!$res['ok']) {
    ob_start();
    include __DIR__ . '/json.php';
    $localRaw = ob_get_clean();
    if ($localRaw !== false && $localRaw !== '') {
        $res = ['ok' => true, 'error' => null, 'code' => 200, 'raw' => $localRaw];
    }
}

if (!$res['ok']) {
    $errMsg = $res['error'];
} else {
    $decoded = json_decode($res['raw'], true);
    if (json_last_error() !== JSON_ERROR_NONE || !isset($decoded['surveys']) || !is_array($decoded['surveys'])) {
        $errMsg = 'Некоректний JSON від json.php: ' . json_last_error_msg();
    } else {
        $surveys = $decoded['surveys'];
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <title>ЛР8 — Перегляд анкет із json.php</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 920px; margin: 36px auto; padding: 0 16px; }
    nav { margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #ddd; display: flex; gap: 16px; flex-wrap: wrap; }
    .error { background: #ffebee; border: 1px solid #c62828; color: #b71c1c; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border: 1px solid #ccc; padding: 10px; text-align: left; vertical-align: top; font-size: 14px; }
    th { background: #f0f2f5; }
  </style>
</head>
<body>
  <nav>
    <a href="index.php">Основне завдання (API)</a>
    <a href="json.php">Бонус: json.php</a>
    <a href="preview.php">Бонус: preview.php</a>
  </nav>

  <h1>Перегляд відповідей анкет (дані з <code>json.php</code>)</h1>
  <p>Джерело даних: <a href="json.php" target="_blank"><code><?= h($jsonEndpoint) ?></code></a></p>

  <?php if ($errMsg !== null): ?>
    <div class="error"><?= h($errMsg) ?></div>
  <?php else: ?>
    <p>Кількість анкет: <strong><?= count($surveys) ?></strong></p>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Ім'я респондента</th>
          <th>Email</th>
          <th>Відповіді на питання</th>
          <th>Файл</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($surveys as $i => $item): ?>
          <?php
            $answersFormatted = '';
            if (!empty($item['answers']) && is_array($item['answers'])) {
                $parts = [];
                foreach ($item['answers'] as $q => $a) {
                    $parts[] = '<strong>' . h($q) . ':</strong> ' . h($a);
                }
                $answersFormatted = implode('<br>', $parts);
            } else {
                $answersFormatted = h($item['answers'] ?? null);
            }
          ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= h($item['name'] ?? null) ?></td>
            <td><?= h($item['email'] ?? null) ?></td>
            <td><?= $answersFormatted ?></td>
            <td><?= h($item['source_file'] ?? null) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</body>
</html>
