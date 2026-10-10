<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../php-api/notifications.php';
if (!app_config()['notifications_enabled']) {
    fwrite(STDOUT, "Notifications désactivées. Aucun envoi.\n");
    exit(0);
}
try {
    $result = process_notification_outbox(db(), 20);
    echo json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit($result['failed'] > 0 ? 1 : 0);
} catch (Throwable $exception) {
    error_log('[notification-worker] ' . $exception->getMessage());
    fwrite(STDERR, "Traitement impossible. Consulter les journaux privés du serveur.\n");
    exit(1);
}
