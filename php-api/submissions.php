<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/notifications.php';

function formation_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'fullName' => $row['full_name'],
        'email' => $row['email'] ?? '',
        'phone' => $row['phone'],
        'trainingType' => $row['training_type'],
        'message' => $row['message'] ?? '',
        'createdAt' => $row['created_at'],
    ];
}

function consultation_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'fullName' => $row['full_name'],
        'email' => $row['email'] ?? '',
        'phone' => $row['phone'],
        'subject' => $row['subject'],
        'preferredDate' => $row['preferred_date'] ?? '',
        'preferredFormat' => $row['preferred_format'] ?? '',
        'message' => $row['message'] ?? '',
        'createdAt' => $row['created_at'],
    ];
}

function testimonial_payload(array $row): array
{
    $name = trim((string) ($row['customer_name'] ?? 'Client E-Digit'));
    return [
        'id' => (int) $row['id'],
        'name' => $name,
        'city' => trim((string) ($row['city'] ?? '')),
        'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
        'avatar' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name) ?: 'ED', 0, 2)),
        'message' => trim((string) ($row['message'] ?? '')),
        'approved' => (bool) ($row['approved'] ?? false),
        'hasPublicationConsent' => !empty($row['publication_consent_at']),
        'createdAt' => $row['created_at'] ?? '',
    ];
}

function admin_testimonials(PDO $pdo, int $limit = 250): array
{
    $limit = max(1, min($limit, 500));
    $statement = $pdo->query("SELECT t.*, c.accepted_at AS publication_consent_at FROM testimonials t LEFT JOIN testimonial_publication_consents c ON c.testimonial_id = t.id ORDER BY t.id DESC LIMIT {$limit}");
    return array_map('testimonial_payload', $statement->fetchAll());
}

function public_testimonials(PDO $pdo): array
{
    $statement = $pdo->query(
        'SELECT t.*, c.accepted_at AS publication_consent_at FROM testimonials t INNER JOIN testimonial_publication_consents c ON c.testimonial_id = t.id WHERE t.approved = 1 ORDER BY t.id DESC LIMIT 18'
    );
    return array_map('testimonial_payload', $statement->fetchAll());
}

function submit_testimonial(PDO $pdo, array $data): array
{
    enforce_rate_limit('testimonial-submission', 6);
    require_legal_acceptance($data);
    if (($data['publicationConsent'] ?? false) !== true) {
        fail(400, 'Votre accord explicite à la publication du témoignage est requis.');
    }
    validate_text_inputs($data, ['name', 'city', 'message']);

    if (!empty($data['honeypot']) || !empty($data['website'])) {
        fail(400, 'Témoignage invalide.');
    }

    $name = trim((string) ($data['name'] ?? ''));
    $city = trim((string) ($data['city'] ?? ''));
    $message = trim((string) ($data['message'] ?? ''));
    $rating = $data['rating'] ?? 5;
    if (!is_int($rating) || $rating < 1 || $rating > 5) fail(400, 'Note invalide.');

    if ($name === '' || $message === '') {
        fail(400, 'Nom et témoignage sont obligatoires.');
    }
    if (mb_strlen($message) < 20) {
        fail(400, 'Le témoignage doit contenir au moins 20 caractères.');
    }

    require_text_length($name, 120, 'Le nom');
    require_text_length($city, 120, 'La ville');
    require_text_length($message, 420, 'Le témoignage');

    $statement = $pdo->prepare(
         'INSERT INTO testimonials (
            customer_name, city, rating, message, approved, created_at
         ) VALUES (?, ?, ?, ?, 0, ?)'
    );
    $statement->execute([
        $name,
        $city !== '' ? $city : null,
        $rating,
        $message,
        now_iso(),
    ]);

    $testimonialId = (int) $pdo->lastInsertId();
    $consent = $pdo->prepare('INSERT INTO testimonial_publication_consents (testimonial_id, accepted_at, policy_version) VALUES (?, ?, ?)');
    $consent->execute([$testimonialId, now_iso(), '2026-09-28']);
    $row = $pdo->prepare('SELECT t.*, c.accepted_at AS publication_consent_at FROM testimonials t INNER JOIN testimonial_publication_consents c ON c.testimonial_id = t.id WHERE t.id = ?');
    $row->execute([$testimonialId]);
    return testimonial_payload($row->fetch());
}

function admin_update_testimonial(PDO $pdo, int $testimonialId, array $data): array
{
    if ($testimonialId <= 0) {
        fail(400, 'Identifiant de témoignage invalide.');
    }

    $existing = $pdo->prepare('SELECT t.*, c.accepted_at AS publication_consent_at FROM testimonials t LEFT JOIN testimonial_publication_consents c ON c.testimonial_id = t.id WHERE t.id = ?');
    $existing->execute([$testimonialId]);
    $row = $existing->fetch();
    if (!$row) {
        fail(404, 'Témoignage introuvable.');
    }

    validate_text_inputs($data, ['name', 'city', 'message']);
    $name = trim(input_text($data, 'name', (string) $row['customer_name']));
    $city = trim(input_text($data, 'city', (string) ($row['city'] ?? '')));
    $message = trim(input_text($data, 'message', (string) $row['message']));
    $rating = $data['rating'] ?? (int) $row['rating'];
    if (!is_int($rating) || $rating < 1 || $rating > 5) fail(400, 'Note invalide.');
    if (array_key_exists('approved', $data) && !is_bool($data['approved'])) fail(400, 'Approbation invalide.');
    $approved = array_key_exists('approved', $data)
        ? truthy($data['approved'], false)
        : (bool) $row['approved'];
    if ($approved && empty($row['publication_consent_at'])) {
        fail(409, 'Publication impossible : aucun accord de publication enregistré.');
    }

    if ($name === '' || $message === '') {
        fail(400, 'Nom et témoignage sont obligatoires.');
    }
    if (mb_strlen($message) < 20) {
        fail(400, 'Le témoignage doit contenir au moins 20 caractères.');
    }
    require_text_length($name, 120, 'Le nom');
    require_text_length($city, 120, 'La ville');
    require_text_length($message, 420, 'Le témoignage');

    $statement = $pdo->prepare(
        'UPDATE testimonials
         SET customer_name = ?, city = ?, rating = ?, message = ?, approved = ?
         WHERE id = ?'
    );
    $statement->execute([
        $name,
        $city !== '' ? $city : null,
        $rating,
        $message,
        $approved ? 1 : 0,
        $testimonialId,
    ]);

    $refresh = $pdo->prepare('SELECT t.*, c.accepted_at AS publication_consent_at FROM testimonials t LEFT JOIN testimonial_publication_consents c ON c.testimonial_id = t.id WHERE t.id = ?');
    $refresh->execute([$testimonialId]);
    return testimonial_payload($refresh->fetch());
}

function admin_delete_testimonial(PDO $pdo, int $testimonialId): void
{
    if ($testimonialId <= 0) {
        fail(400, 'Identifiant de témoignage invalide.');
    }
    $statement = $pdo->prepare('DELETE FROM testimonials WHERE id = ?');
    $statement->execute([$testimonialId]);
    if ($statement->rowCount() !== 1) {
        fail(404, 'Témoignage introuvable.');
    }
}

function submit_formation(PDO $pdo, array $data): array
{
    enforce_rate_limit('formation-inscription', 12);
    require_legal_acceptance($data);
    validate_text_inputs($data, ['fullName', 'email', 'phone', 'trainingType', 'message']);
    $fullName = trim((string) ($data['fullName'] ?? ''));
    $email = normalize_email($data['email'] ?? '');
    $phone = normalize_phone($data['phone'] ?? '');
    validate_contact_phone($phone, true);
    validate_contact_email($email);
    $trainingType = trim((string) ($data['trainingType'] ?? ''));
    $message = trim((string) ($data['message'] ?? ''));
    if ($fullName === '' || $phone === '' || $trainingType === '') {
        fail(400, 'Nom, téléphone et type de formation sont obligatoires.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail(400, 'Email invalide.');
    }
    if (!empty($data['honeypot'])) {
        fail(400, 'Demande invalide.');
    }
    require_text_length($fullName, 120, 'Le nom');
    require_text_length($trainingType, 160, 'Le type de formation');
    require_text_length($message, 2000, 'Le message');
    $statement = $pdo->prepare(
        'INSERT INTO formation_inscriptions (
            full_name, email, phone, training_type, message, created_at
         ) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $fullName, $email ?: null, $phone, $trainingType, $message ?: null, now_iso(),
    ]);
    $row = $pdo->prepare('SELECT * FROM formation_inscriptions WHERE id = ?');
    $row->execute([(int) $pdo->lastInsertId()]);
    $payload = formation_payload($row->fetch());

    enqueue_admin_notification($pdo, 'formation', $payload);

    return $payload;
}

function submit_consultation(PDO $pdo, array $data): array
{
    enforce_rate_limit('consultation-demande', 12);
    require_legal_acceptance($data);
    validate_text_inputs($data, ['fullName', 'email', 'phone', 'subject', 'message']);
    $fullName = trim((string) ($data['fullName'] ?? ''));
    $email = normalize_email($data['email'] ?? '');
    $phone = normalize_phone($data['phone'] ?? '');
    validate_contact_phone($phone, true);
    validate_contact_email($email);
    [$preferredDate, $preferredFormat] = validated_appointment($data);
    $subject = trim((string) ($data['subject'] ?? ''));
    if ($fullName === '' || $phone === '' || $subject === '') {
        fail(400, 'Nom, téléphone et objet sont obligatoires.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail(400, 'Email invalide.');
    }
    if (!empty($data['honeypot'])) {
        fail(400, 'Demande invalide.');
    }
    require_text_length($fullName, 120, 'Le nom');
    require_text_length($subject, 160, 'Le type de consultation');
    require_text_length(trim((string) ($data['message'] ?? '')), 2000, 'Le message');
    $statement = $pdo->prepare(
        'INSERT INTO consultations_bzzworld (
            full_name, email, phone, subject, preferred_date, preferred_format,
            message, created_at
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $fullName,
        $email ?: null,
        $phone,
        $subject,
        $preferredDate ?: null,
        $preferredFormat ?: null,
        trim((string) ($data['message'] ?? '')) ?: null,
        now_iso(),
    ]);
    $row = $pdo->prepare('SELECT * FROM consultations_bzzworld WHERE id = ?');
    $row->execute([(int) $pdo->lastInsertId()]);
    $payload = consultation_payload($row->fetch());

    enqueue_admin_notification($pdo, 'consultation', $payload);

    return $payload;
}
