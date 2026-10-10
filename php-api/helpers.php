<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

function now_iso(): string
{
    return gmdate('Y-m-d\TH:i:s\Z');
}

function decode_json_input(string $raw, bool $allowList = false, int $maxBytes = 1048576): array
{
    if (strlen($raw) > $maxBytes) {
        fail(413, 'Requête trop volumineuse.');
    }
    if (trim($raw) === '') {
        return [];
    }
    try {
        $decoded = json_decode($raw, false, 64, JSON_THROW_ON_ERROR);
        if (!$decoded instanceof stdClass && !($allowList && is_array($decoded))) {
            fail(400, 'Un objet JSON est requis.');
        }
        return json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        fail(400, 'JSON invalide.');
    }
}

function json_input(bool $allowList = false, int $maxBytes = 1048576): array
{
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $maxBytes) {
        fail(413, 'Requête trop volumineuse.');
    }
    $contentType = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
    if ($contentType !== 'application/json') {
        fail(415, 'Le type application/json est requis.');
    }
    // Read one extra byte so chunked requests cannot evade CONTENT_LENGTH.
    $raw = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if ($raw === false) fail(400, 'Corps de requête illisible.');
    return decode_json_input($raw, $allowList, $maxBytes);
}

function api_response(int $status, array $payload, array $cookies = []): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Cross-Origin-Resource-Policy: same-origin');

    foreach ($cookies as $cookie) {
        header('Set-Cookie: ' . $cookie, false);
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function api_error(int $status, string $message): void
{
    api_response($status, ['message' => $message]);
}

final class ApiException extends RuntimeException
{
    public int $status;

    public function __construct(int $status, string $message)
    {
        $this->status = $status;
        parent::__construct($message);
    }
}

function fail(int $status, string $message): void
{
    throw new ApiException($status, $message);
}

function database_error_status(PDOException $exception): int
{
    $driverCode = (int) ($exception->errorInfo[1] ?? $exception->getCode());
    $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
    return in_array($driverCode, [2002, 2003, 2006, 2013], true) || str_starts_with($sqlState, '08') ? 503 : 500;
}

function normalize_email($value): string
{
    if (!is_string($value) && $value !== null) fail(400, 'Email invalide.');
    return strtolower(trim((string) ($value ?? '')));
}

function normalize_phone($value): string
{
    if (!is_string($value) && $value !== null) fail(400, 'Téléphone invalide.');
    return trim((string) ($value ?? ''));
}

function normalize_code($value): string
{
    if (!is_string($value) && $value !== null) fail(400, 'Code invalide.');
    return strtoupper(preg_replace('/\s+/', '-', trim((string) ($value ?? ''))));
}

function optional_float($value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_numeric($value) || !is_finite((float) $value)) {
        return null;
    }
    return (float) $value;
}

function optional_int($value): ?int
{
    $f = optional_float($value);
    return $f === null ? null : (int) $f;
}

function truthy($value, bool $default = true): bool
{
    if ($value === null) {
        return $default;
    }
    if (is_bool($value)) {
        return $value;
    }
    if (is_numeric($value)) {
        return ((float) $value) != 0.0;
    }
    $v = strtolower(trim((string) $value));
    return !in_array($v, ['0', 'false', 'no', 'non', 'off'], true);
}

function slugify(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return 'produit';
    }
    // Keep public URLs deterministic on Windows and Linux. Some Windows iconv
    // builds transliterate an accented letter as two tokens ("é" -> "-e"),
    // which made clean product URLs point to the catalogue's first item.
    $value = strtr($value, [
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'Ç' => 'C', 'ç' => 'c',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'Ñ' => 'N', 'ñ' => 'n',
        'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Œ' => 'OE',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'œ' => 'oe',
        'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ý' => 'Y', 'Ÿ' => 'Y', 'ý' => 'y', 'ÿ' => 'y',
        'Æ' => 'AE', 'æ' => 'ae', '’' => "'", '–' => '-', '—' => '-',
    ]);
    $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    $value = preg_replace('/[^a-zA-Z0-9]+/', '-', $value) ?? 'produit';
    $value = strtolower(trim($value, '-'));
    return $value !== '' ? $value : 'produit';
}

function sha256_hex(string $value): string
{
    return hash('sha256', $value);
}

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT);
}

function verify_password(string $password, string $stored): bool
{
    return password_verify($password, $stored);
}

function random_token(): string
{
    return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
}

function set_cookie_header(
    string $name,
    string $value,
    ?int $maxAge = null,
    string $sameSite = 'Lax'
): string
{
    $cfg = app_config();
    $parts = [];
    $parts[] = $name . '=' . rawurlencode($value);
    $parts[] = 'Path=/';
    if ($maxAge !== null) {
        $parts[] = 'Max-Age=' . $maxAge;
    }
    $parts[] = 'HttpOnly';
    $parts[] = 'SameSite=' . ($sameSite === 'Strict' ? 'Strict' : 'Lax');
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    $forwardedHttps = $cfg['trust_proxy'] && strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https';
    if ($cfg['is_prod'] || ($https !== '' && $https !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443 || $forwardedHttps || str_starts_with(strtolower((string) $cfg['url']), 'https://')) {
        $parts[] = 'Secure';
    }
    return implode('; ', $parts);
}

function delete_cookie_header(string $name): string
{
    return set_cookie_header($name, '', 0);
}

function cookie_value(string $name): ?string
{
    if (!isset($_COOKIE[$name])) {
        return null;
    }
    return is_string($_COOKIE[$name]) ? $_COOKIE[$name] : null;
}

function get_settings(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT `key`, `value` FROM settings');
    $rows = $stmt->fetchAll();
    $settings = [];

    foreach ($rows as $row) {
        $decoded = json_decode((string) $row['value'], true);
        $settings[$row['key']] = $decoded === null && json_last_error() !== JSON_ERROR_NONE
            ? $row['value']
            : $decoded;
    }

    return $settings;
}

function request_api_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $position = strpos($path, '/api');
    if ($position !== false) {
        $path = substr($path, $position);
    }
    return rtrim($path, '/') ?: '/';
}

function canonical_origin(string $url): ?string
{
    $parts = parse_url(trim($url));
    if (!is_array($parts)) {
        return null;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
    if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }

    $port = isset($parts['port']) ? (int) $parts['port'] : null;
    $defaultPort = $scheme === 'https' ? 443 : 80;
    return $scheme . '://' . $host . ($port !== null && $port !== $defaultPort ? ':' . $port : '');
}

function enforce_same_origin(string $method): void
{
    if (in_array(strtoupper($method), ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }

    $fetchSite = strtolower(trim((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
    if ($fetchSite === 'cross-site') {
        fail(403, 'Requete intersite refusee.');
    }

    $originHeader = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($originHeader !== '') {
        $actual = canonical_origin($originHeader);
        $expected = canonical_origin((string) app_config()['url']);
        if ($actual === null || $expected === null || !hash_equals($expected, $actual)) {
            fail(403, 'Origine de requete invalide.');
        }
        return;
    }

    // Modern browsers send Origin for state-changing fetch/form requests. A
    // cookie-authenticated request without it is rejected, while cookie-less
    // command-line API clients remain supported.
    $config = app_config();
    if (
        cookie_value((string) $config['customer_cookie']) !== null
        || cookie_value((string) $config['admin_cookie']) !== null
    ) {
        fail(403, 'Origine de requete requise.');
    }
}

function client_ip(): string
{
    if (app_config()['trust_proxy']) {
        $forwarded = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')[0] ?? '');
        if (filter_var($forwarded, FILTER_VALIDATE_IP)) {
            return $forwarded;
        }
    }

    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : 'unknown';
}

function require_legal_acceptance(array $data): void
{
    if (($data['legalAccepted'] ?? false) !== true) {
        fail(400, 'Vous devez accepter les conditions et la politique de confidentialité.');
    }
}

function input_text(array $data, string $key, string $default = ''): string
{
    $value = $data[$key] ?? $default;
    if (!is_string($value)) fail(400, 'Le champ ' . $key . ' doit être du texte.');
    if (str_contains($value, "\0")) fail(400, 'Champ texte invalide.');
    return $value;
}

function validate_text_inputs(array $data, array $fields): void
{
    foreach ($fields as $field) input_text($data, $field);
}

function validate_password_input(string $password, bool $creating = false): void
{
    // bcrypt only authenticates its first 72 bytes. Reject ambiguous suffixes.
    if (str_contains($password, "\0") || strlen($password) > 72) {
        fail(400, 'Le mot de passe doit contenir au maximum 72 octets et aucun caractère nul.');
    }
    if ($creating && mb_strlen($password) < 10) {
        fail(400, 'Le mot de passe doit contenir au moins 10 caractères.');
    }
}

function require_positive_id(string $value): int
{
    if (!preg_match('/^[1-9][0-9]{0,18}$/D', $value) || (string) (int) $value !== $value) {
        fail(400, 'Identifiant invalide.');
    }
    return (int) $value;
}

function require_text_length(string $value, int $max, string $label): void
{
    if (mb_strlen($value) > $max) {
        fail(400, $label . ' est trop long.');
    }
}

function enforce_rate_limit(string $scope, int $maxHits): void
{
    $window = max(1, app_config()['rate_limit_window']);
    $key = hash('sha256', $scope . '|' . client_ip());
    $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'edigit-rate-' . substr(hash('sha256', __DIR__), 0, 16);
    if (is_link($directory) || (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory))) {
        fail(503, 'Service temporairement indisponible. Réessayez plus tard.');
    }
    $path = $directory . DIRECTORY_SEPARATOR . $key . '.json';
    if (is_link($path)) fail(503, 'Service temporairement indisponible. Réessayez plus tard.');
    $now = time();
    $handle = @fopen($path, 'c+');
    if ($handle === false) {
        error_log('[rate-limit] Temporary storage unavailable.');
        fail(503, 'Service temporairement indisponible. Réessayez plus tard.');
    }
    @chmod($path, 0600);

    try {
        if (!flock($handle, LOCK_EX)) {
            fail(503, 'Service temporairement indisponible. Réessayez plus tard.');
        }
        $raw = stream_get_contents($handle);
        $hits = json_decode($raw ?: '[]', true);
        if ($raw === false || !is_array($hits) || !array_is_list($hits)) fail(503, 'Service temporairement indisponible. Réessayez plus tard.');
        $hits = array_values(array_filter(
            $hits,
            static fn($timestamp): bool => is_numeric($timestamp) && $now - (int) $timestamp <= $window
        ));
        if (count($hits) >= $maxHits) {
            header('Retry-After: ' . $window);
            fail(429, 'Trop de tentatives. Réessaie plus tard.');
        }
        $hits[] = $now;
        $encoded = json_encode($hits, JSON_THROW_ON_ERROR);
        if (!ftruncate($handle, 0) || !rewind($handle) || fwrite($handle, $encoded) !== strlen($encoded) || !fflush($handle)) {
            fail(503, 'Service temporairement indisponible. Réessayez plus tard.');
        }
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function transaction(PDO $pdo, callable $callback)
{
    $pdo->beginTransaction();
    try {
        $result = $callback();
        $pdo->commit();
        return $result;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
