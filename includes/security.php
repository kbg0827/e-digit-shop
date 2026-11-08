<?php

declare(strict_types=1);

// Loaded before any page output. No host header or request value enters the CSP.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header_remove('X-Powered-By');

if (PHP_SAPI !== 'cli') set_exception_handler(static function (Throwable $exception): void {
    error_log('[page] ' . get_class($exception) . ': service unavailable');
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Service indisponible</title><h1>Service temporairement indisponible</h1><p>Veuillez réessayer plus tard.</p></html>';
});

function edigit_csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) $nonce = base64_encode(random_bytes(24));
    return $nonce;
}

function edigit_security_headers(): void
{
    if (headers_sent()) return;
    $nonce = edigit_csp_nonce();
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self' 'nonce-{$nonce}' https://connect.facebook.net; script-src-attr 'none'; style-src 'self' 'unsafe-inline'; font-src 'self' data:; img-src 'self' data: https:; connect-src 'self' https://www.facebook.com https://connect.facebook.net; manifest-src 'self'; worker-src 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Content-Type: text/html; charset=utf-8');
    $secure = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    if ($secure) header('Strict-Transport-Security: max-age=31536000');
    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array($page, ['account.php', 'admin.php', 'checkout.php', 'login.php', 'register.php'], true)) {
        header('Cache-Control: no-store, private');
    }
}

edigit_security_headers();
