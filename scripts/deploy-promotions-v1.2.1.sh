#!/bin/sh
# Run from the private website root, beside laravel_app and public_html.
set -eu
cd "$(dirname "$0")/laravel_app"

case "${1:-}" in
prepare)
    /usr/bin/php <<'PHP'
<?php
$state = 'storage/framework/deploy-v1.2.1';
if (is_file($state.'.applied') || is_file($state.'.prepared')) {
    echo "PREPARED_OR_APPLIED\n";
    exit(0);
}
if (file_put_contents('storage/framework/site-maintenance.json', json_encode(['enabled' => true]), LOCK_EX) === false) {
    throw new RuntimeException('Cannot enable maintenance.');
}
$backup = 'database/before-v1.2.1-20261107.sqlite';
$db = new PDO('sqlite:database/database.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA busy_timeout=10000');
if (!is_file($backup)) {
    $db->exec('VACUUM INTO '.$db->quote($backup));
}
$copy = new PDO('sqlite:'.$backup);
if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
    throw new RuntimeException('Database backup integrity check failed.');
}
if (file_put_contents($state.'.prepared', gmdate('c'), LOCK_EX) === false) {
    throw new RuntimeException('Cannot record preparation.');
}
echo 'BACKUP_OK '.filesize($backup)." bytes; MAINTENANCE_ON\n";
PHP
    ;;
apply)
    if [ -f storage/framework/deploy-v1.2.1.applied ]; then
        echo ALREADY_APPLIED
        exit 0
    fi
    /usr/bin/php <<'PHP'
<?php
if (!is_file('storage/framework/deploy-v1.2.1.prepared') || trim(file_get_contents('VERSION')) !== '1.2.1') {
    throw new RuntimeException('Preparation or release version missing.');
}
$maintenance = json_decode(file_get_contents('storage/framework/site-maintenance.json'), true);
if (($maintenance['enabled'] ?? null) !== true) {
    throw new RuntimeException('Maintenance must be enabled before migration.');
}
PHP
    /usr/bin/php artisan migrate --force --no-interaction \
        --path=database/migrations/2026_11_06_135532_add_promotion_rules_and_order_snapshot.php \
        --path=database/migrations/2026_11_07_004236_add_commune_delivery_rates.php
    /usr/bin/php artisan optimize:clear --no-interaction
    /usr/bin/php <<'PHP'
<?php
$db = new PDO('sqlite:database/database.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($db->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
    throw new RuntimeException('Database integrity check failed.');
}
$prices = ['alpha-blossom' => 57, 'alphavmax' => 57, 'minoseed' => 57, 'angel-moon' => 59, 'alphameta' => 60, 'alphaspin-straw' => 199, 'ismart-s3-pillow' => 230, 'alphaspin' => 639, 'ismart-s3' => 1480];
$query = $db->prepare('SELECT amount FROM product_prices WHERE product_id = ? AND market_id = ?');
foreach ($prices as $id => $amount) {
    $query->execute([$id, 'usa']);
    if ((float) $query->fetchColumn() !== (float) $amount) {
        throw new RuntimeException('USA price verification failed: '.$id);
    }
}
if ((int) $db->query('SELECT COUNT(*) FROM delivery_rates')->fetchColumn() !== 24) {
    throw new RuntimeException('Expected 24 commune delivery rates.');
}
foreach (['FLASH-ALPHAMETA-NOV26', 'FLASH-ALPHAVMAX-NOV26', 'FLASH-ZENBRU-NOV26'] as $code) {
    $query = $db->prepare('SELECT rules FROM discounts WHERE code = ?');
    $query->execute([$code]);
    $rules = json_decode($query->fetchColumn() ?: '', true);
    if (empty($rules['automatic']) || ($rules['minBv'] ?? null) !== 100 || ($rules['endsOn'] ?? '') !== '2026-11-10') {
        throw new RuntimeException('Campaign verification failed: '.$code);
    }
}
if (file_put_contents('storage/framework/site-maintenance.json', json_encode(['enabled' => false]), LOCK_EX) === false) {
    throw new RuntimeException('Cannot reopen storefront.');
}
if (file_put_contents('storage/framework/deploy-v1.2.1.applied', gmdate('c'), LOCK_EX) === false) {
    throw new RuntimeException('Cannot record deployment.');
}
echo "RELEASE_1.2.1_OK; USA_PRICES_9; COMMUNES_24; CAMPAIGNS_3; MAINTENANCE_OFF\n";
PHP
    ;;
*)
    echo 'Usage: /bin/sh deploy-promotions-v1.2.1.sh prepare|apply' >&2
    exit 2
    ;;
esac
