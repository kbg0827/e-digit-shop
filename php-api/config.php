<?php

declare(strict_types=1);

function load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if ($name === '') {
            continue;
        }

        $_ENV[$name] = $value;
        putenv($name . '=' . $value);
    }
}

$customEnvFile = getenv('EDIGIT_ENV_FILE');
if (is_string($customEnvFile) && $customEnvFile !== '' && is_file($customEnvFile)) {
    load_env($customEnvFile);
} else {
    // A client-controlled Host header must never select a development config.
    // Local previews explicitly set EDIGIT_ENV_FILE in the development router.
    load_env(__DIR__ . '/.env');
}

function env_value(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return (string) $value;
}

function app_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $env = env_value('APP_ENV', 'production');
    $isProd = in_array(strtolower($env), ['prod', 'production'], true);

    $candidate = [
        'env' => $env,
        'debug' => env_value('APP_DEBUG', '0') === '1',
        'is_prod' => $isProd,
        'url' => env_value('APP_URL', 'http://localhost/ashion-master'),
        'seo_url' => env_value('SITE_URL', env_value('APP_URL', 'http://localhost/ashion-master')),
        'seo_default_description' => env_value('SEO_DEFAULT_DESCRIPTION', 'Produits BZZWORLD, formations digitales, ebooks et consultations : découvrez les offres E-Digit Shop et les tarifs selon votre pays.'),
        'trust_proxy' => env_value('TRUST_PROXY', '0') === '1',
        'auto_migrate' => env_value('AUTO_MIGRATE', $isProd ? '0' : '1') === '1',
        'session_days' => (int) env_value('SESSION_DAYS', '30'),
        'admin_session_hours' => (int) env_value('ADMIN_SESSION_HOURS', '8'),
        'rate_limit_window' => (int) env_value('RATE_LIMIT_WINDOW_SECONDS', '60'),
        'rate_limit_auth_max' => (int) env_value('RATE_LIMIT_AUTH_MAX', '20'),
        'rate_limit_admin_max' => (int) env_value('RATE_LIMIT_ADMIN_MAX', '30'),
        'rate_limit_order_max' => (int) env_value('RATE_LIMIT_ORDER_MAX', '15'),
        'rate_limit_ai_max' => (int) env_value('RATE_LIMIT_AI_MAX', '10'),
        'customer_cookie' => 'edigit_customer_session',
        'admin_cookie' => 'edigit_admin_session',
        'db' => [
            'host' => env_value('DB_HOST', '127.0.0.1'),
            'port' => (int) env_value('DB_PORT', '3306'),
            'name' => env_value('DB_NAME', 'edigit_shop'),
            'user' => env_value('DB_USER', 'root'),
            'pass' => env_value('DB_PASS', ''),
            'charset' => 'utf8mb4',
        ],
        'admin_passcode' => env_value('ADMIN_PASSCODE', ''),
        'admin_passcode_hash' => env_value('ADMIN_PASSCODE_HASH', ''),
        'notifications_enabled' => env_value('NOTIFICATIONS_ENABLED', '0') === '1',
        'mail_from' => env_value('MAIL_FROM', 'centreeaide@gmail.com'),
        'mail_from_name' => env_value('MAIL_FROM_NAME', 'E-DIGIT Notifications'),
        'mail_to' => env_value('MAIL_TO', 'centreeaide@gmail.com'),
        'whatsapp_admin_number' => env_value('WHATSAPP_ADMIN_NUMBER', ''),
        'callmebot_api_key' => env_value('CALLMEBOT_API_KEY', ''),
        'ai' => [
            'enabled' => env_value('AI_ASSISTANT_ENABLED', '0') === '1',
            'api_key' => env_value('OPENAI_API_KEY', ''),
            'model' => trim((string) env_value('OPENAI_MODEL', '')),
        ],
        'smtp' => [
            'host' => env_value('SMTP_HOST', 'smtp.gmail.com'),
            'port' => (int) env_value('SMTP_PORT', '587'),
            'username' => env_value('SMTP_USERNAME', ''),
            'password' => env_value('SMTP_PASSWORD', ''),
            'encryption' => env_value('SMTP_ENCRYPTION', 'tls'),
            'auth' => env_value('SMTP_AUTH', '1') === '1',
        ],
    ];

    if ($isProd) {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        $problems = [];
        $url = (string) $candidate['url'];
        $seoUrl = (string) $candidate['seo_url'];
        $db = $candidate['db'];
        $adminHash = trim((string) $candidate['admin_passcode_hash']);

        if ($candidate['debug']) {
            $problems[] = 'APP_DEBUG doit être égal à 0';
        }
        if ($candidate['auto_migrate']) {
            $problems[] = 'AUTO_MIGRATE doit être égal à 0 en production';
        }
        if (!str_starts_with($url, 'https://') || preg_match('/localhost|127\.0\.0\.1/i', $url)) {
            $problems[] = 'APP_URL doit utiliser le domaine HTTPS public';
        }
        if (!str_starts_with($seoUrl, 'https://') || preg_match('/localhost|127\.0\.0\.1/i', $seoUrl)) {
            $problems[] = 'SITE_URL doit utiliser le domaine HTTPS public';
        }
        if ($db['user'] === 'root' || trim((string) $db['pass']) === '') {
            $problems[] = 'un utilisateur MySQL dédié avec mot de passe est requis';
        }
        if (!preg_match('/^[a-f0-9]{64}$/iD', $adminHash) && (password_get_info($adminHash)['algo'] ?? null) === null) {
            $problems[] = 'ADMIN_PASSCODE_HASH doit contenir un password_hash valide';
        }
        if (trim((string) $candidate['admin_passcode']) !== '') {
            $problems[] = 'ADMIN_PASSCODE doit rester vide en production';
        }
        if ($candidate['notifications_enabled']) {
            $smtp = $candidate['smtp'];
            if (
                trim((string) $smtp['host']) === ''
                || trim((string) $smtp['username']) === ''
                || trim((string) $smtp['password']) === ''
            ) {
                $problems[] = 'la configuration SMTP est incomplète';
            }
        }

        if ($problems !== []) {
            throw new RuntimeException(
                'Configuration production invalide : ' . implode('; ', $problems) . '.'
            );
        }

        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
    }

    $config = $candidate;
    return $config;
}
