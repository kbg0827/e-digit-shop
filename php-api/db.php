<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    static $initialized = false;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = app_config()['db'];
    if (!preg_match('/^[A-Za-z0-9_]+$/', $cfg['name'])) {
        throw new RuntimeException('Nom de base de données invalide.');
    }

    $isLocalDatabaseHost = in_array((string) $cfg['host'], ['localhost', '127.0.0.1', '::1'], true);

    if (!app_config()['is_prod'] && $isLocalDatabaseHost) {
        $serverDsn = sprintf(
            'mysql:host=%s;port=%d;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['charset']
        );
        $server = new PDO($serverDsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $server->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            $cfg['name']
        ));
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['name'],
        $cfg['charset']
    );

    $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    if (!$initialized) {
        if (app_config()['auto_migrate']) {
            migrate_database($pdo);
        }
        $initialized = true;
    }

    return $pdo;
}

function initialize_schema(PDO $pdo): void
{
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Schéma MySQL introuvable.');
    }

    execute_sql_batch($pdo, $schema);
}

function execute_sql_batch(PDO $pdo, string $sql): void
{
    $sql = preg_replace('/^\s*CREATE DATABASE.*?;\s*/mi', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*USE\s+.*?;\s*/mi', '', $sql) ?? $sql;

    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [] as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}

function migrate_database(PDO $pdo): array
{
    initialize_schema($pdo);
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            version VARCHAR(190) PRIMARY KEY,
            applied_at VARCHAR(40) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $directory = __DIR__ . '/migrations';
    $files = is_dir($directory) ? glob($directory . '/*.sql') : [];
    sort($files, SORT_STRING);
    $applied = [];

    foreach ($files as $file) {
        $version = basename($file, '.sql');
        if (!preg_match('/^[A-Za-z0-9_.-]+$/', $version)) {
            throw new RuntimeException('Nom de migration invalide : ' . $version);
        }
        $exists = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = ?');
        $exists->execute([$version]);
        if ($exists->fetchColumn()) {
            continue;
        }

        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('Migration illisible : ' . $version);
        }

        // MySQL implicitly commits DDL statements. Migrations must therefore be
        // idempotent; the version is recorded only after the full batch succeeds.
        execute_sql_batch($pdo, $sql);
        $record = $pdo->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)');
        $record->execute([$version, gmdate('Y-m-d\TH:i:s\Z')]);
        $applied[] = $version;
    }

    return $applied;
}
