<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli-server'
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1'
    || !preg_match('/^127\.0\.0\.1:[0-9]+$/D', $_SERVER['HTTP_HOST'] ?? '')
) {
    http_response_code(404);
    return true;
}

$_SERVER['HTTP_HOST'] = 'drberthe.e-digitshop.com';
return require __DIR__ . '/dev-router.php';
