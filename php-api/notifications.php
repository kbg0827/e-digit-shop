<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function admin_notification_targets(): array
{
    $config = app_config();
    return [
        'email' => (string) ($config['mail_to'] ?? 'centreeaide@gmail.com'),
        'whatsapp' => (string) ($config['whatsapp_admin_number'] ?? ''),
        'callmebot_api_key' => (string) ($config['callmebot_api_key'] ?? ''),
    ];
}

function enqueue_admin_notification(PDO $pdo, string $type, array $payload): void
{
    if (!app_config()['notifications_enabled']) {
        return;
    }

    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($encoded)) {
        throw new RuntimeException('Notification impossible à sérialiser.');
    }

    $statement = $pdo->prepare(
        'INSERT INTO notification_outbox
            (type, payload, status, attempts, available_at, created_at)
         VALUES (?, ?, ?, 0, ?, ?)'
    );
    $statement->execute([$type, $encoded, 'pending', time(), now_iso()]);
}

function send_admin_email_notification(
    string $subject,
    string $body,
    string $clientEmail = '',
    string $clientName = ''
): bool {
    $config = app_config();
    $targets = admin_notification_targets();

    $to = trim((string) ($targets['email'] ?? ''));
    $from = trim((string) ($config['mail_from'] ?? ''));
    $fromName = trim((string) ($config['mail_from_name'] ?? 'Centre E-Aide'));
    $smtp = $config['smtp'] ?? [];

    if ($to === '') {
        error_log('[notification][email] cible absente');
        return false;
    }

    if (
        trim((string) ($smtp['host'] ?? '')) === ''
        || trim((string) ($smtp['username'] ?? '')) === ''
        || trim((string) ($smtp['password'] ?? '')) === ''
    ) {
        error_log('[notification][email] SMTP non configuré (host/username/password manquants)');
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Timeout = 10;
        $mail->getSMTPInstance()->Timelimit = 20;
        $mail->SMTPDebug = 0;
        $mail->Host = (string) $smtp['host'];
        $mail->Port = (int) ($smtp['port'] ?? 587);
        $mail->SMTPAuth = (bool) ($smtp['auth'] ?? true);

        $encryption = strtolower((string) ($smtp['encryption'] ?? 'tls'));
        if ($encryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->Username = (string) $smtp['username'];
        $mail->Password = (string) $smtp['password'];
        $mail->CharSet = 'UTF-8';

        $effectiveFrom = $from !== '' ? $from : (string) $smtp['username'];
        $mail->setFrom($effectiveFrom, $fromName);
        $mail->addAddress($to, 'Centre E-Aide');

        if ($clientEmail !== '' && filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($clientEmail, trim($clientName) !== '' ? $clientName : $clientEmail);
        }

        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->isHTML(false);

        $mail->send();
        error_log('[notification][email] envoyé SMTP');
        return true;
    } catch (Exception $exception) {
        error_log('[notification][email] échec SMTP');
        return false;
    }
}

function send_admin_whatsapp_notification(string $message): bool
{
    $targets = admin_notification_targets();
    $phone = preg_replace('/\D+/', '', (string) ($targets['whatsapp'] ?? ''));
    $apiKey = trim((string) ($targets['callmebot_api_key'] ?? ''));

    if ($phone === '' || $apiKey === '') {
        error_log('[notification][whatsapp] non configuré (numéro ou clé manquante)');
        return false;
    }

    $url = 'https://api.callmebot.com/whatsapp.php?phone='
        . rawurlencode($phone)
        . '&text=' . rawurlencode($message)
        . '&apikey=' . rawurlencode($apiKey);

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 10,
            'follow_location' => 0,
            'max_redirects' => 0,
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);

    $response = @file_get_contents($url, false, $context, 0, 65537);
    $responseHeaders = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
    $responseStatus = $responseHeaders[0] ?? '';
    if ($response === false || strlen($response) > 65536 || !preg_match('#^HTTP/\S+ 2\d\d(?:\s|$)#', $responseStatus)) {
        error_log('[notification][whatsapp] échec appel API');
        return false;
    }

    error_log('[notification][whatsapp] envoyé');
    return true;
}

function build_notification_text(string $type, array $payload): array
{
    $createdAt = (string) ($payload['createdAt'] ?? now_iso());
    $fullName = trim((string) ($payload['fullName'] ?? ''));
    $email = trim((string) ($payload['email'] ?? ''));
    $phone = trim((string) ($payload['phone'] ?? ''));

    if ($type === 'formation') {
        $service = (string) ($payload['trainingType'] ?? 'Formation');
        $message = (string) ($payload['message'] ?? '');
        $requestedItem = (string) ($payload['requestedItem'] ?? '');
        $priceUsd = trim((string) ($payload['priceUsd'] ?? ''));

        if ($requestedItem === '' && preg_match('/Formation, livre ou ebook souhaité\s*:\s*(.+)/i', $message, $m)) {
            $requestedItem = trim((string) ($m[1] ?? ''));
        }
        if ($priceUsd === '' && preg_match('/Prix\s*:\s*\$?\s*([0-9]+(?:[.,][0-9]+)?)/i', $message, $m)) {
            $priceUsd = str_replace(',', '.', trim((string) ($m[1] ?? '')));
        }

        $displayName = $fullName !== '' ? $fullName : 'Client';
        $subject = 'Nouvelle demande de formation';
        $body = "Nouvelle demande de formation\n\n"
            . "Nom : {$displayName}\n"
            . "Téléphone : {$phone}\n"
            . "Email : {$email}\n"
            . "Type de demande : {$service}\n"
            . "Formation / ebook : {$requestedItem}\n"
            . "Prix : " . ($priceUsd !== '' ? ('$' . $priceUsd) : '') . "\n"
            . "Message : {$message}\n"
            . "Date : {$createdAt}";
        return [$subject, $body, $email, $displayName];
    }

    if ($type === 'consultation') {
        $service = (string) ($payload['subject'] ?? 'Consultation');
        $preferredDate = (string) ($payload['preferredDate'] ?? '');
        $preferredFormat = (string) ($payload['preferredFormat'] ?? '');
        $message = (string) ($payload['message'] ?? '');
        if ($preferredDate !== '') {
            $message .= ($message !== '' ? ' | ' : '') . 'Date souhaitée: ' . $preferredDate;
        }
        if ($preferredFormat !== '') {
            $message .= ($message !== '' ? ' | ' : '') . 'Format: ' . $preferredFormat;
        }
        $displayName = $fullName !== '' ? $fullName : 'Client';
        $subject = 'Nouveau message de ' . $displayName;
        $body = "Nom : {$displayName}\n"
            . "Email : {$email}\n"
            . "Téléphone : {$phone}\n"
            . "Service demandé : {$service}\n"
            . "Message : {$message}\n"
            . "Date : {$createdAt}";
        return [$subject, $body, $email, $displayName];
    }

    if ($type === 'register') {
        $firstName = trim((string) ($payload['firstName'] ?? ''));
        $lastName = trim((string) ($payload['lastName'] ?? ''));
        $displayName = trim($firstName . ' ' . $lastName);
        if ($displayName === '') {
            $displayName = 'Client';
        }
        $service = 'Inscription compte client';
        $subject = 'Nouveau message de ' . $displayName;
        $body = "Nom : {$displayName}\n"
            . "Email : {$email}\n"
            . "Téléphone : {$phone}\n"
            . "Service demandé : {$service}\n"
            . "Message : Création de compte client\n"
            . "Date : {$createdAt}";
        return [$subject, $body, $email, $displayName];
    }

    if ($type === 'order') {
        $number = trim((string) ($payload['number'] ?? 'Commande'));
        $customer = is_array($payload['customer'] ?? null) ? $payload['customer'] : [];
        $displayName = trim((string) (($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? '')));
        $email = trim((string) ($customer['email'] ?? ''));
        $phone = trim((string) ($customer['phone'] ?? ''));
        $rawItems = $payload['items'] ?? [];
        $items = array_map(
            static fn(array $item): string => sprintf('%s x%d', (string) ($item['name'] ?? 'Produit'), (int) ($item['quantity'] ?? 0)),
            array_values(array_filter(is_array($rawItems) ? $rawItems : [], 'is_array'))
        );
        $subject = 'Nouvelle commande ' . $number;
        $body = "Commande : {$number}\n"
            . 'Client : ' . ($displayName !== '' ? $displayName : 'Client') . "\n"
            . "Téléphone : {$phone}\n"
            . "Email : {$email}\n"
            . 'Articles : ' . implode(', ', $items) . "\n"
            . 'Cadeaux : ' . implode(', ', array_column($payload['promotions']['gifts'] ?? [], 'label')) . "\n"
            . 'Pays de la promotion : ' . ($payload['promotions']['country'] ?? '') . "\n"
            . 'Livraison : ' . (!empty($payload['delivery']['included']) ? ($payload['delivery']['commune'] . ' — ' . $payload['delivery']['fee'] . ' USD inclus') : 'Non incluse — à confirmer') . "\n"
            . 'Total : ' . (string) ($payload['total'] ?? 0) . " USD\n"
            . 'Date : ' . (string) ($payload['createdAt'] ?? now_iso());
        return [$subject, $body, $email, $displayName];
    }

    $subject = 'Nouveau message de Client';
    $body = "Nom : Client\nEmail : {$email}\nTéléphone : {$phone}\nService demandé : {$type}\nMessage :\nDate : {$createdAt}";
    return [$subject, $body, $email, 'Client'];
}

function notify_admin_submission(string $type, array $payload): array
{
    if (!app_config()['notifications_enabled']) {
        return [
            'email' => true,
            'whatsapp' => true,
            'disabled' => true,
        ];
    }

    [$subject, $body, $clientEmail, $clientName] = build_notification_text($type, $payload);

    $config = app_config();
    $targets = admin_notification_targets();
    $smtp = $config['smtp'] ?? [];
    $emailConfigured = trim((string) ($targets['email'] ?? '')) !== ''
        && trim((string) ($smtp['host'] ?? '')) !== ''
        && trim((string) ($smtp['username'] ?? '')) !== ''
        && trim((string) ($smtp['password'] ?? '')) !== '';
    $whatsAppConfigured = trim((string) ($targets['whatsapp'] ?? '')) !== ''
        && trim((string) ($targets['callmebot_api_key'] ?? '')) !== '';

    $emailOk = !$emailConfigured || send_admin_email_notification($subject, $body, $clientEmail, $clientName);
    $whatsAppOk = !$whatsAppConfigured || send_admin_whatsapp_notification($subject . "\n" . $body);

    return [
        'email' => $emailOk,
        'whatsapp' => $whatsAppOk,
        'emailConfigured' => $emailConfigured,
        'whatsappConfigured' => $whatsAppConfigured,
    ];
}

function process_notification_outbox(PDO $pdo, int $limit = 20): array
{
    if (!app_config()['notifications_enabled']) {
        return ['processed' => 0, 'failed' => 0, 'disabled' => true];
    }

    $limit = max(1, min($limit, 100));
    $statement = $pdo->prepare(
        "SELECT * FROM notification_outbox
         WHERE status IN ('pending', 'retry', 'processing') AND available_at <= ?
         ORDER BY id ASC LIMIT {$limit}"
    );
    $statement->execute([time()]);
    $processed = 0;
    $failed = 0;

    foreach ($statement->fetchAll() as $row) {
        $claim = $pdo->prepare(
            "UPDATE notification_outbox
             SET status = 'processing', attempts = attempts + 1, available_at = ?
             WHERE id = ? AND status IN ('pending', 'retry', 'processing') AND available_at <= ?"
        );
        $claim->execute([time() + 900, $row['id'], time()]);
        if ($claim->rowCount() !== 1) {
            continue;
        }

        try {
            $payload = json_decode((string) $row['payload'], true, 512, JSON_THROW_ON_ERROR);
            $result = notify_admin_submission((string) $row['type'], is_array($payload) ? $payload : []);
            if (!$result['email'] || !$result['whatsapp']) {
                throw new RuntimeException('Un canal de notification a échoué.');
            }
            $done = $pdo->prepare(
                "UPDATE notification_outbox
                 SET status = 'sent', processed_at = ?, last_error = NULL WHERE id = ?"
            );
            $done->execute([now_iso(), $row['id']]);
            $processed++;
        } catch (Throwable $exception) {
            $attempts = (int) $row['attempts'] + 1;
            $status = $attempts >= 5 ? 'failed' : 'retry';
            $retryAt = time() + min(3600, 60 * (2 ** max(0, $attempts - 1)));
            $retry = $pdo->prepare(
                'UPDATE notification_outbox
                 SET status = ?, available_at = ?, last_error = ? WHERE id = ?'
            );
            $retry->execute([$status, $retryAt, mb_substr($exception->getMessage(), 0, 1000), $row['id']]);
            $failed++;
        }
    }

    return ['processed' => $processed, 'failed' => $failed, 'disabled' => false];
}
