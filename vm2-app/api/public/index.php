<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path !== '/api/health') {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

$database = 'down';
try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        (string) getenv('DB_HOST'),
        (string) getenv('DB_PORT'),
        (string) getenv('DB_NAME')
    );
    $pdo = new PDO($dsn, (string) getenv('DB_READ_USER'), (string) getenv('DB_READ_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);
    $pdo->query('SELECT 1');
    $database = 'up';
} catch (PDOException $e) {
    error_log('Health check database error: ' . $e->getMessage());
}

$mqtt = 'down';
$socket = @fsockopen((string) getenv('MQTT_HOST'), (int) getenv('MQTT_PORT'), $errno, $errstr, 3);
if ($socket !== false) {
    fclose($socket);
    $mqtt = 'up';
}

$healthy = $database === 'up' && $mqtt === 'up';
http_response_code($healthy ? 200 : 503);
echo json_encode([
    'status' => $healthy ? 'ok' : 'degraded',
    'php' => PHP_VERSION,
    'database' => $database,
    'mqtt' => $mqtt,
    'time' => gmdate('c'),
]);