<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/notifications.php';

function verify_stored_password(string $password, string $stored): bool
{
    if (str_starts_with($stored, 'pbkdf2_sha256$')) {
        $parts = explode('$', $stored, 4);
        if (count($parts) !== 4) {
            return false;
        }
        [, $rounds, $saltHex, $digestHex] = $parts;
        if (!ctype_digit($rounds) || (int) $rounds < 1 || (int) $rounds > 1000000 || !ctype_xdigit($saltHex) || strlen($saltHex) % 2 !== 0 || strlen($saltHex) > 256 || !preg_match('/^[a-f0-9]{64}$/iD', $digestHex)) {
            return false;
        }
        $salt = hex2bin($saltHex);
        $digest = hash_pbkdf2('sha256', $password, $salt, (int) $rounds, 64, false);
        return hash_equals($digestHex, $digest);
    }
    return verify_password($password, $stored);
}

function create_session(PDO $pdo, string $role, ?int $customerId = null): string
{
    $token = random_token();
    $config = app_config();
    $duration = $role === 'admin'
        ? max(1, (int) $config['admin_session_hours']) * 3600
        : max(1, (int) $config['session_days']) * 86400;
    $statement = $pdo->prepare(
        'INSERT INTO sessions (token_hash, role, customer_id, expires_at, created_at)
         VALUES (?, ?, ?, ?, ?)'
    );
    $statement->execute([
        sha256_hex($token),
        $role,
        $customerId,
        time() + $duration,
        now_iso(),
    ]);
    return $token;
}

function clear_session(PDO $pdo, ?string $token, string $role): void
{
    if ($token === null || $token === '') {
        return;
    }
    $statement = $pdo->prepare('DELETE FROM sessions WHERE token_hash = ? AND role = ?');
    $statement->execute([sha256_hex($token), $role]);
}

function require_session(PDO $pdo, string $role): array
{
    $config = app_config();
    $cookieName = $role === 'admin' ? $config['admin_cookie'] : $config['customer_cookie'];
    $token = cookie_value($cookieName);
    if ($token === null || !preg_match('/^[A-Za-z0-9_-]{43}$/D', $token)) {
        fail(401, 'Session requise.');
    }
    $statement = $pdo->prepare(
        'SELECT * FROM sessions WHERE token_hash = ? AND role = ? AND expires_at > ?'
    );
    $statement->execute([sha256_hex($token), $role, time()]);
    $session = $statement->fetch();
    if (!$session) {
        fail(401, 'Session expirée.');
    }
    return $session;
}

function current_customer(PDO $pdo): ?array
{
    try {
        $session = require_session($pdo, 'customer');
    } catch (ApiException) {
        return null;
    }
    $statement = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $statement->execute([$session['customer_id']]);
    return $statement->fetch() ?: null;
}

function require_customer(PDO $pdo): array
{
    $session = require_session($pdo, 'customer');
    $statement = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $statement->execute([$session['customer_id']]);
    $customer = $statement->fetch();
    if (!$customer) {
        fail(401, 'Compte introuvable.');
    }
    return $customer;
}

function customer_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'firstName' => $row['first_name'] ?? '',
        'lastName' => $row['last_name'] ?? '',
        'email' => $row['email'],
        'phone' => $row['phone'] ?? '',
        'address1' => $row['address1'] ?? '',
        'address2' => $row['address2'] ?? '',
        'city' => $row['city'] ?? '',
        'country' => $row['country'] ?? '',
    ];
}

function admin_user_count(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
}

function admin_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'fullName' => $row['full_name'] ?? '',
        'email' => $row['email'],
    ];
}

function log_customer_activity(PDO $pdo, int $customerId, string $action, string $details = ''): void
{
    $statement = $pdo->prepare(
        'INSERT INTO customer_activity (customer_id, action, details, created_at)
         VALUES (?, ?, ?, ?)'
    );
    $statement->execute([$customerId, $action, trim($details), now_iso()]);
}

function customer_activities(PDO $pdo, int $customerId, int $limit = 30): array
{
    $limit = max(1, min($limit, 100));
    $statement = $pdo->prepare(
        "SELECT id, action, details, created_at
         FROM customer_activity
         WHERE customer_id = ?
         ORDER BY id DESC
         LIMIT {$limit}"
    );
    $statement->execute([$customerId]);
    return array_map(static fn(array $row): array => [
        'id' => (int) $row['id'],
        'action' => $row['action'],
        'details' => $row['details'] ?? '',
        'createdAt' => $row['created_at'],
    ], $statement->fetchAll());
}

function register_customer(PDO $pdo, array $data): array
{
    enforce_rate_limit('auth-register', app_config()['rate_limit_auth_max']);
    require_legal_acceptance($data);
    validate_customer_fields($data, true);
    $email = normalize_email($data['email'] ?? '');
    $password = input_text($data, 'password');
    validate_password_input($password, true);
    validate_contact_email($email, true);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail(400, 'Email invalide.');
    }

    $exists = $pdo->prepare('SELECT 1 FROM customers WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetchColumn()) {
        fail(409, 'Un compte existe déjà avec cet email.');
    }

    return transaction($pdo, static function () use ($pdo, $data, $email, $password): array {
        $timestamp = now_iso();
        $statement = $pdo->prepare(
            'INSERT INTO customers (
                first_name, last_name, email, phone, address1, address2, city,
                country, password_hash, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            trim((string) ($data['firstName'] ?? '')),
            trim((string) ($data['lastName'] ?? '')),
            $email,
            normalize_phone($data['phone'] ?? ''),
            trim((string) ($data['address1'] ?? '')),
            trim((string) ($data['address2'] ?? '')),
            trim((string) ($data['city'] ?? '')),
            trim((string) ($data['country'] ?? '')),
            hash_password($password),
            $timestamp,
            $timestamp,
        ]);
        $id = (int) $pdo->lastInsertId();
        $token = create_session($pdo, 'customer', $id);
        log_customer_activity($pdo, $id, 'register', 'Création du compte client');
        $customerQuery = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
        $customerQuery->execute([$id]);
        $customer = $customerQuery->fetch();
        $customerPayload = customer_payload($customer);

        enqueue_admin_notification($pdo, 'register', array_merge($customerPayload, [
            'createdAt' => $timestamp,
        ]));

        return ['customer' => $customerPayload, 'token' => $token];
    });
}

function login_customer(PDO $pdo, array $data): array
{
    enforce_rate_limit('auth-login', app_config()['rate_limit_auth_max']);
    $email = normalize_email($data['email'] ?? '');
    validate_contact_email($email, true);
    $password = input_text($data, 'password');
    validate_password_input($password);
    $statement = $pdo->prepare('SELECT * FROM customers WHERE email = ?');
    $statement->execute([$email]);
    $customer = $statement->fetch();
    if (!$customer || !verify_stored_password($password, $customer['password_hash'])) {
        fail(401, 'Identifiants invalides.');
    }

    return transaction($pdo, static function () use ($pdo, $customer): array {
        clear_session($pdo, cookie_value(app_config()['customer_cookie']), 'customer');
        $token = create_session($pdo, 'customer', (int) $customer['id']);
        log_customer_activity($pdo, (int) $customer['id'], 'login', 'Connexion au compte');
        return ['customer' => customer_payload($customer), 'token' => $token];
    });
}

function logout_customer(PDO $pdo): void
{
    $config = app_config();
    $token = cookie_value($config['customer_cookie']);
    $customer = current_customer($pdo);
    transaction($pdo, static function () use ($pdo, $token, $customer): void {
        clear_session($pdo, $token, 'customer');
        if ($customer) {
            log_customer_activity($pdo, (int) $customer['id'], 'logout', 'Déconnexion du compte');
        }
    });
}

function update_customer(PDO $pdo, array $customer, array $data): array
{
    validate_customer_fields($data, true);
    return transaction($pdo, static function () use ($pdo, $customer, $data): array {
        $statement = $pdo->prepare(
            'UPDATE customers SET first_name = ?, last_name = ?, phone = ?,
             address1 = ?, address2 = ?, city = ?, country = ?, updated_at = ?
             WHERE id = ?'
        );
        $statement->execute([
            trim((string) ($data['firstName'] ?? '')),
            trim((string) ($data['lastName'] ?? '')),
            normalize_phone($data['phone'] ?? ''),
            trim((string) ($data['address1'] ?? '')),
            trim((string) ($data['address2'] ?? '')),
            trim((string) ($data['city'] ?? '')),
            trim((string) ($data['country'] ?? '')),
            now_iso(),
            $customer['id'],
        ]);
        log_customer_activity($pdo, (int) $customer['id'], 'profile_update', 'Mise à jour du profil client');
        $refresh = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
        $refresh->execute([$customer['id']]);
        return customer_payload($refresh->fetch());
    });
}

function admin_login(PDO $pdo, string $passcode): string
{
    enforce_rate_limit('admin-login', app_config()['rate_limit_admin_max']);
    if (!verify_admin_setup_passcode($passcode)) {
        fail(401, 'Code admin incorrect.');
    }
    return transaction($pdo, static function () use ($pdo): string {
        clear_session($pdo, cookie_value(app_config()['admin_cookie']), 'admin');
        return create_session($pdo, 'admin');
    });
}

function verify_admin_setup_passcode(string $passcode): bool
{
    $config = app_config();
    $configuredHash = trim((string) $config['admin_passcode_hash']);
    if ($configuredHash === '' && !$config['is_prod'] && (string) $config['admin_passcode'] !== '') {
        $configuredHash = sha256_hex((string) $config['admin_passcode']);
    }
    return verify_admin_passcode_hash($passcode, $configuredHash);
}

function verify_admin_passcode_hash(string $passcode, string $configuredHash): bool
{
    if ($passcode === '' || strlen($passcode) > 256 || str_contains($passcode, "\0")) return false;
    // Compatibility with existing deployments. A salted password_hash should
    // replace legacy unsalted SHA-256 hashes during the next secret rotation.
    if (preg_match('/^[a-f0-9]{64}$/iD', $configuredHash)) {
        return hash_equals(strtolower($configuredHash), sha256_hex($passcode));
    }
    $info = password_get_info($configuredHash);
    if (($info['algo'] ?? null) === null || (($info['algoName'] ?? '') === 'bcrypt' && strlen($passcode) > 72)) return false;
    return password_verify($passcode, $configuredHash);
}

function create_admin_user(PDO $pdo, array $data): array
{
    enforce_rate_limit('admin-register', app_config()['rate_limit_admin_max']);

    $hasAdmin = admin_user_count($pdo) > 0;
    if ($hasAdmin) {
        require_session($pdo, 'admin');
    } elseif (!verify_admin_setup_passcode(input_text($data, 'setupCode'))) {
        fail(401, 'Code de création administrateur incorrect.');
    }

    $email = normalize_email($data['email'] ?? '');
    $password = input_text($data, 'password');
    $fullName = trim(input_text($data, 'fullName'));
    validate_contact_email($email, true);
    validate_password_input($password, true);

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail(400, 'Email administrateur invalide.');
    }
    require_text_length($fullName, 255, 'Le nom administrateur');

    $exists = $pdo->prepare('SELECT 1 FROM admin_users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetchColumn()) {
        fail(409, 'Un administrateur existe déjà avec cet email.');
    }

    return transaction($pdo, static function () use ($pdo, $email, $password, $fullName, $hasAdmin): array {
        $timestamp = now_iso();
        $statement = $pdo->prepare(
            'INSERT INTO admin_users (full_name, email, password_hash, active, created_at, updated_at)
             VALUES (?, ?, ?, 1, ?, ?)'
        );
        $statement->execute([
            $fullName,
            $email,
            hash_password($password),
            $timestamp,
            $timestamp,
        ]);
        $id = (int) $pdo->lastInsertId();
        $refresh = $pdo->prepare('SELECT * FROM admin_users WHERE id = ?');
        $refresh->execute([$id]);
        $admin = $refresh->fetch();
        $payload = admin_payload($admin);

        return [
            'admin' => $payload,
            'token' => $hasAdmin ? null : create_session($pdo, 'admin'),
        ];
    });
}

function admin_account_login(PDO $pdo, array $data): string
{
    enforce_rate_limit('admin-login', app_config()['rate_limit_admin_max']);

    $email = normalize_email($data['email'] ?? '');
    $password = input_text($data, 'password');
    validate_contact_email($email, true);
    validate_password_input($password);
    $statement = $pdo->prepare('SELECT * FROM admin_users WHERE email = ? AND active = 1');
    $statement->execute([$email]);
    $admin = $statement->fetch();

    if (!$admin || !verify_stored_password($password, $admin['password_hash'])) {
        fail(401, 'Identifiants administrateur invalides.');
    }

    return transaction($pdo, static function () use ($pdo, $admin): string {
        $statement = $pdo->prepare('UPDATE admin_users SET last_login_at = ?, updated_at = ? WHERE id = ?');
        $timestamp = now_iso();
        $statement->execute([$timestamp, $timestamp, $admin['id']]);
        clear_session($pdo, cookie_value(app_config()['admin_cookie']), 'admin');
        return create_session($pdo, 'admin');
    });
}

function admin_authenticate(PDO $pdo, array $data): string
{
    if (trim(input_text($data, 'email')) !== '' || trim(input_text($data, 'password')) !== '') {
        return admin_account_login($pdo, $data);
    }

    return admin_login($pdo, input_text($data, 'passcode'));
}

function admin_logout(PDO $pdo): void
{
    $config = app_config();
    transaction($pdo, static fn() => clear_session(
        $pdo,
        cookie_value($config['admin_cookie']),
        'admin'
    ));
}
