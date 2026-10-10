<?php
declare(strict_types=1);
putenv('EDIGIT_ENV_FILE=' . __DIR__ . '/env.testing');
require __DIR__ . '/../php-api/analytics.php';
$directory = sys_get_temp_dir() . '/edigit-analytics-test-' . bin2hex(random_bytes(6));
putenv('ANALYTICS_DIR=' . $directory);
analytics_record_pageview('accueil');
analytics_record_pageview('accueil');
analytics_record_pageview('produits');
$result = analytics_summary();
if ($result['total'] !== 3 || $result['today'] !== 3 || count($result['daily']) !== 30) throw new RuntimeException('Invalid summary');
$stored = json_decode(file_get_contents($directory . '/' . gmdate('Y-m-d') . '.json'), true);
if ($stored !== ['accueil' => 2, 'produits' => 1]) throw new RuntimeException('Unexpected analytics data');
try { analytics_record_pageview('client@example.com'); throw new RuntimeException('Invalid page accepted'); }
catch (ApiException $e) { if ($e->status !== 400) throw $e; }
$old = $directory . '/' . gmdate('Y-m-d', strtotime('-90 days')) . '.json';
file_put_contents($old, '{"accueil":9}');
analytics_record_pageview('boutique');
if (is_file($old)) throw new RuntimeException('Retention failed');
echo "Analytics: totals, daily breakdown, whitelist, minimal storage and 90-day retention passed.\n";
