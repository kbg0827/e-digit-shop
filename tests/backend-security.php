<?php
declare(strict_types=1);
putenv('EDIGIT_ENV_FILE=' . __DIR__ . '/env.testing');
require __DIR__ . '/../php-api/accounts.php';
require __DIR__ . '/../php-api/submissions.php';
require __DIR__ . '/../php-api/orders.php';

$passed = 0;
function check_security(bool $condition, string $label): void {
    global $passed;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $passed++;
}
function rejected_security(callable $call, int $status, string $label): void {
    try { $call(); } catch (ApiException $e) { check_security($e->status === $status, $label); return; }
    throw new RuntimeException('Accepted invalid input: ' . $label);
}

// A database double makes authorization/moderation checks independent of MySQL.
final class SecurityStatement extends PDOStatement {
    public function __construct(private SecurityDatabase $db, private string $sql) {}
    public function execute(?array $params = null): bool { $this->db->executions[] = [$this->sql, $params]; return true; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed { return $this->db->row; }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return $this->db->row ? [$this->db->row] : []; }
}
final class SecurityDatabase extends PDO {
    public array $executions = [];
    public array|false $row = false;
    public function __construct() {}
    public function prepare(string $query, array $options = []): PDOStatement|false { return new SecurityStatement($this, $query); }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false { $this->executions[] = [$query, []]; return new SecurityStatement($this, $query); }
    public function exec(string $statement): int|false { $this->executions[] = [$statement, []]; return 1; }
}

check_security(decode_json_input('{"name":"Client","items":[1]}')['name'] === 'Client', 'JSON object');
check_security(database_error_status(new PDOException('isolated connection refusal', 2002)) === 503, 'DB connection unavailable status');
check_security(database_error_status(new PDOException('isolated query failure', 1064)) === 500, 'DB query error status');
$connectionError = new PDOException('isolated state'); $connectionError->errorInfo = ['08006', 0];
check_security(database_error_status($connectionError) === 503, 'DB connection SQLSTATE status');
check_security(decode_json_input('[{"id":"one"}]', true)[0]['id'] === 'one', 'admin import list compatibility');
foreach (['[]', 'null', '123', '"text"', '{bad', str_repeat('[', 65) . '0' . str_repeat(']', 65)] as $json) {
    rejected_security(fn() => decode_json_input($json), 400, 'invalid JSON shape/depth');
}
rejected_security(fn() => decode_json_input('{"x":"' . str_repeat('a', 257) . '"}', false, 256), 413, 'actual body byte limit');
foreach ([[], true, 123] as $value) {
    rejected_security(fn() => normalize_email($value), 400, 'email field type');
    rejected_security(fn() => input_text(['password' => $value], 'password'), 400, 'password field type');
}
foreach ([false, 'true', 'false', 1, [], ['yes']] as $consent) {
    rejected_security(fn() => require_legal_acceptance(['legalAccepted' => $consent]), 400, 'explicit boolean legal acceptance');
}
require_legal_acceptance(['legalAccepted' => true]);
validate_password_input('LongPassword10!', true);
validate_password_input(str_repeat('a', 72), true);
rejected_security(fn() => validate_password_input('short', true), 400, 'minimum password length');
rejected_security(fn() => validate_password_input(str_repeat('a', 73), true), 400, 'bcrypt truncation');
rejected_security(fn() => validate_password_input(str_repeat('é', 37), true), 400, 'bcrypt unicode bytes');
rejected_security(fn() => validate_password_input("longpassword\0suffix", true), 400, 'password null byte');
check_security(verify_admin_setup_passcode('') === false, 'empty configured setup code cannot authenticate');
check_security(verify_admin_passcode_hash('test-private-code', password_hash('test-private-code', PASSWORD_BCRYPT)), 'salted admin password hash');
check_security(!verify_admin_passcode_hash('incorrect', password_hash('test-private-code', PASSWORD_BCRYPT)), 'wrong salted admin code denied');
check_security(verify_admin_passcode_hash('legacy-private-code', sha256_hex('legacy-private-code')), 'deprecated SHA256 deployment compatibility');
check_security(!verify_admin_passcode_hash(str_repeat('a', 73), password_hash(str_repeat('a', 72), PASSWORD_BCRYPT)), 'admin bcrypt code suffix denied');
if (defined('PASSWORD_ARGON2ID')) check_security(verify_admin_passcode_hash('test-private-code', password_hash('test-private-code', PASSWORD_ARGON2ID)), 'Argon2 admin hash when available');
check_security(!verify_stored_password('password', 'pbkdf2_sha256$99999999999$abcd$' . str_repeat('a', 64)), 'legacy password work limit');
check_security(!verify_stored_password('password', 'pbkdf2_sha256$1$invalid$' . str_repeat('a', 64)), 'legacy password malformed salt');

$_COOKIE = [];
$_SERVER['HTTP_ORIGIN'] = 'http://127.0.0.1:8765';
enforce_same_origin('POST');
$_SERVER['HTTP_ORIGIN'] = 'https://attacker.example';
rejected_security(fn() => enforce_same_origin('POST'), 403, 'cross-origin write');
$_SERVER['HTTP_ORIGIN'] = 'null';
rejected_security(fn() => enforce_same_origin('PUT'), 403, 'opaque origin write');
$_SERVER['HTTP_ORIGIN'] = 'http://127.0.0.1:8765';
$_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
rejected_security(fn() => enforce_same_origin('DELETE'), 403, 'cross-site fetch metadata');
unset($_SERVER['HTTP_SEC_FETCH_SITE'], $_SERVER['HTTP_ORIGIN']);
$_COOKIE[app_config()['customer_cookie']] = random_token();
rejected_security(fn() => enforce_same_origin('POST'), 403, 'cookie write requires origin');
$_COOKIE = [];
enforce_same_origin('POST');
check_security(canonical_origin('https://SITE.example:443/shop') === 'https://site.example', 'origin canonical default port');
check_security(canonical_origin('https://user@site.example') === null, 'origin rejects credentials');
check_security(str_contains(set_cookie_header('test', 'token', null, 'Strict'), 'HttpOnly; SameSite=Strict'), 'admin cookie flags');
$_SERVER['HTTPS'] = 'on';
check_security(str_contains(set_cookie_header('test', 'token'), '; Secure'), 'HTTPS cookie Secure even in development');
unset($_SERVER['HTTPS']);

$db = new SecurityDatabase();
rejected_security(fn() => require_session($db, 'admin'), 401, 'admin requires session');
$_COOKIE[app_config()['admin_cookie']] = ['bad'];
rejected_security(fn() => require_session($db, 'admin'), 401, 'array cookie rejected');
$_COOKIE[app_config()['admin_cookie']] = str_repeat('x', 100000);
rejected_security(fn() => require_session($db, 'admin'), 401, 'oversized token rejected before SQL');
check_security(count($db->executions) === 0, 'invalid tokens make no SQL query');
$token = random_token();
$_COOKIE[app_config()['admin_cookie']] = $token;
rejected_security(fn() => require_session($db, 'admin'), 401, 'expired or mismatched session rejected');
[$sql, $bindings] = $db->executions[0];
check_security(str_contains($sql, 'role = ? AND expires_at > ?') && $bindings[0] === sha256_hex($token) && $bindings[1] === 'admin', 'session role expiry and hash enforced in SQL');
$_COOKIE = [];
foreach (['0', '-1', '1junk', '01', '1 OR 1=1', '9999999999999999999'] as $id) rejected_security(fn() => require_positive_id($id), 400, 'strict route identifier');
check_security(require_positive_id('123') === 123, 'valid route identifier');

$_SERVER['REMOTE_ADDR'] = '192.0.2.' . random_int(1, 254);
rejected_security(fn() => submit_testimonial($db, ['legalAccepted' => true, 'publicationConsent' => false]), 400, 'testimonial needs publication consent');
rejected_security(fn() => submit_testimonial($db, ['legalAccepted' => true, 'publicationConsent' => 'true']), 400, 'publication consent must be boolean');
$db->row = ['id' => 1, 'customer_name' => 'Client', 'city' => '', 'message' => 'Un témoignage réel suffisamment long.', 'rating' => 5, 'approved' => 0, 'created_at' => now_iso(), 'publication_consent_at' => null];
rejected_security(fn() => admin_update_testimonial($db, 1, ['approved' => true]), 409, 'admin cannot publish legacy testimonial without agreement');
check_security(testimonial_payload($db->row)['hasPublicationConsent'] === false, 'legacy consent visibly missing');
$db->executions = [];
public_testimonials($db);
check_security(str_contains($db->executions[0][0], 'INNER JOIN testimonial_publication_consents') && str_contains($db->executions[0][0], 't.approved = 1'), 'public testimonial query requires recorded consent and approval');
$db->executions = [];
$migrationSql = file_get_contents(__DIR__ . '/../php-api/migrations/20260928_001_testimonial_publication_consent.sql');
check_security(is_string($migrationSql), 'consent migration readable');
execute_sql_batch($db, $migrationSql);
check_security(count($db->executions) === 2 && str_contains($db->executions[0][0], 'CREATE TABLE IF NOT EXISTS testimonial_publication_consents') && str_contains($db->executions[1][0], 'SET t.approved = 0') && str_contains($db->executions[1][0], 'c.testimonial_id IS NULL'), 'migration creates consent table then unpublishes legacy reviews');
rejected_security(fn() => create_order($db, ['legalAccepted' => true, 'items' => ['invalid' => 1]]), 400, 'order items must be a list');
rejected_security(fn() => validated_appointment(['preferredDate' => []]), 400, 'appointment type');

$scope = 'security-test-' . bin2hex(random_bytes(8));
enforce_rate_limit($scope, 1);
rejected_security(fn() => enforce_rate_limit($scope, 1), 429, 'rate limit denies second request');
$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'edigit-rate-' . substr(hash('sha256', realpath(__DIR__ . '/../php-api')), 0, 16);
$path = $directory . DIRECTORY_SEPARATOR . hash('sha256', $scope . '|' . client_ip()) . '.json';
file_put_contents($path, 'corrupted');
rejected_security(fn() => enforce_rate_limit($scope, 1), 503, 'rate storage corruption fails closed');
unlink($path);
echo "$passed backend security checks passed.\n";
