<?php
// Diagnostics are never available over HTTP, even without Apache rules.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$result = [
    'phpVersion' => PHP_VERSION,
    'pdoLoaded' => extension_loaded('pdo'),
    'pdoMysqlLoaded' => extension_loaded('pdo_mysql'),
    'envFileExists' => is_file(__DIR__ . '/php-api/.env'),
    'configLoaded' => false,
    'dbConfig' => null,
    'dbConnection' => null,
    'schemaFileExists' => is_file(__DIR__ . '/php-api/schema.sql'),
    'schemaInit' => null,
    'error' => null,
];

try {
    require_once __DIR__ . '/php-api/config.php';
    $result['configLoaded'] = true;
    $config = app_config();
    $db = $config['db'];
    $result['dbConfig'] = [
        'host' => $db['host'] ?? null,
        'port' => $db['port'] ?? null,
        'name' => $db['name'] ?? null,
        'user' => $db['user'] ?? null,
        'passSet' => isset($db['pass']) && trim((string) $db['pass']) !== '',
        'env' => $config['env'] ?? null,
        'debug' => $config['debug'] ?? null,
        'isProd' => $config['is_prod'] ?? null,
        'appUrl' => $config['url'] ?? null,
    ];

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        $db['port'],
        $db['name'],
        $db['charset'] ?? 'utf8mb4'
    );
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $result['dbConnection'] = 'ok';

    require_once __DIR__ . '/php-api/db.php';
    initialize_schema($pdo);
    $result['schemaInit'] = 'ok';
} catch (Throwable $e) {
    $result['error'] = [
        'class' => get_class($e),
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
    ];
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
