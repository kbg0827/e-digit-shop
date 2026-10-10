<?php
// Run from the deployment directory with the configured PHP CLI. This script
// intentionally applies only the consent migration, without catalogue seeds.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once __DIR__ . '/../php-api/db.php';

try {
    if (app_config()['auto_migrate']) throw new RuntimeException('Désactivez AUTO_MIGRATE avant cette migration ciblée.');
    $pdo = db();
    $version = '20260928_001_testimonial_publication_consent';
    $sql = file_get_contents(__DIR__ . '/../php-api/migrations/' . $version . '.sql');
    if ($sql === false) throw new RuntimeException('Migration introuvable.');
    execute_sql_batch($pdo, $sql);
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(190) PRIMARY KEY, applied_at VARCHAR(40) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $record = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version, applied_at) VALUES (?, ?)');
    $record->execute([$version, gmdate('Y-m-d\TH:i:s\Z')]);
    echo "Migration de consentement appliquée. Les anciens témoignages sans preuve sont désapprouvés et masqués.\n";
} catch (Throwable $exception) {
    error_log('[security-migration] Failed (' . get_class($exception) . ').');
    fwrite(STDERR, "Migration impossible. Vérifiez la configuration et les droits MySQL; aucun secret n'est affiché.\n");
    exit(1);
}
