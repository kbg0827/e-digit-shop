<?php
declare(strict_types=1);
putenv('EDIGIT_ENV_FILE=' . __DIR__ . '/env.testing');
require __DIR__ . '/../php-api/helpers.php';
try {
    enforce_rate_limit('storage-failure-test', 1);
    throw new RuntimeException('Storage failure was not rejected.');
} catch (ApiException $e) {
    if ($e->status !== 503) throw $e;
    echo "Rate-limit storage failure safely returns 503.\n";
}
