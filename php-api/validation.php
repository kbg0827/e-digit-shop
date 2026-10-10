<?php
declare(strict_types=1);

function validate_contact_email(string $email, bool $required = false): void
{
    if (($required && $email === '') || strlen($email) > 255 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        fail(400, 'Email invalide.');
    }
}

function validate_contact_phone(string $phone, bool $required = false): void
{
    if (!$required && $phone === '') return;
    $digits = preg_replace('/\D/', '', $phone) ?? '';
    if (!preg_match('/^\+?[0-9\s().-]+$/D', $phone) || strlen($phone) > 32 || strlen($digits) < 6 || strlen($digits) > 15) {
        fail(400, 'Entrez un numéro de téléphone valide (6 à 15 chiffres).');
    }
}

function validate_customer_fields(array $data, bool $requireName = false): void
{
    $fields = ['firstName' => 120, 'lastName' => 120, 'address1' => 255, 'address2' => 255, 'city' => 120, 'country' => 120];
    foreach ($fields as $name => $max) {
        require_text_length(trim(input_text($data, $name)), $max, 'Le champ ' . $name);
    }
    if ($requireName && trim((string) ($data['firstName'] ?? '')) === '') fail(400, 'Le nom est obligatoire.');
    validate_contact_phone(trim(input_text($data, 'phone')));
}

function validated_appointment(array $data): array
{
    $date = trim(input_text($data, 'preferredDate'));
    $time = trim(input_text($data, 'preferredTime'));
    $format = trim(input_text($data, 'preferredFormat'));
    // Accept the previous client format while cached pages are being refreshed.
    if (preg_match('/^(\d{4}-\d{2}-\d{2}) à (\d{2}:\d{2})$/uD', $date, $parts)) {
        $date = $parts[1];
        if ($time === '') $time = $parts[2];
    } elseif (preg_match('/^Heure souhaitée : (\d{2}:\d{2})$/uD', $date, $parts)) {
        $date = '';
        if ($time === '') $time = $parts[1];
    }
    if ($date !== '') {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Africa/Kinshasa'));
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < (new DateTimeImmutable('today', new DateTimeZone('Africa/Kinshasa')))->format('Y-m-d')) {
            fail(400, 'Choisissez une date valide, aujourd’hui ou ultérieure.');
        }
    }
    if ($time !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time)) fail(400, 'Heure invalide.');
    if (!in_array($format, ['', 'En ligne', 'Téléphone / WhatsApp', 'Présentiel à Kinshasa'], true)) fail(400, 'Format de rendez-vous invalide.');
    return [$date . ($time !== '' ? ($date !== '' ? ' à ' : 'Heure souhaitée : ') . $time : ''), $format];
}
