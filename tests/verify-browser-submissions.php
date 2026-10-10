<?php
// Read-only verification of the two fictitious browser submissions, local DB only.
declare(strict_types=1);
require_once __DIR__ . '/../php-api/db.php';
if (app_config()['db']['name'] !== 'edigit_isolated_test' || app_config()['db']['host'] !== '127.0.0.1') throw new RuntimeException('Isolated database required');
$pdo=db();
$order=$pdo->query("SELECT id, order_number, first_name FROM orders WHERE first_name = 'TEST LOCAL COMMANDE' ORDER BY id DESC LIMIT 1")->fetch();
$consult=$pdo->query("SELECT id, full_name, subject, preferred_date, preferred_format FROM consultations_bzzworld WHERE full_name = 'TEST LOCAL CONSULTATION' ORDER BY id DESC LIMIT 1")->fetch();
if (!$order || !$consult) throw new RuntimeException('Browser submission not persisted');
$items=$pdo->prepare('SELECT COUNT(*) FROM order_items WHERE order_id=?'); $items->execute([$order['id']]);
if ((int)$items->fetchColumn()<1) throw new RuntimeException('Order items missing');
if ($consult['preferred_date'] !== '2026-10-01 à 14:30') throw new RuntimeException('Appointment slot not preserved: '.$consult['preferred_date']);
echo json_encode(['order'=>$order['order_number'],'consultationId'=>$consult['id'],'appointment'=>$consult['preferred_date'],'verified'=>'Both browser submissions persisted with their details'], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT), PHP_EOL;
