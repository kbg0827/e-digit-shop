<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SubmissionService
{
    public function __construct(public NotificationService $notifications) {}

    public function publicTestimonials(): array
    {
        return DB::table('testimonials as t')->join('testimonial_publication_consents as c', 'c.testimonial_id', '=', 't.id')
            ->where('t.approved', 1)->orderByDesc('t.id')->limit(18)->select('t.*', 'c.accepted_at as publication_consent_at')
            ->get()->map(fn (object $row): array => $this->testimonialPayload($row))->all();
    }

    public function adminTestimonials(): array
    {
        return DB::table('testimonials as t')->leftJoin('testimonial_publication_consents as c', 'c.testimonial_id', '=', 't.id')
            ->orderByDesc('t.id')->limit(250)->select('t.*', 'c.accepted_at as publication_consent_at')
            ->get()->map(fn (object $row): array => $this->testimonialPayload($row))->all();
    }

    public function submitTestimonial(Request $request): array
    {
        ApiSupport::throttle($request, 'testimonial-submission', 6);
        $input = ApiSupport::jsonInput($request);
        ApiSupport::legal($input);
        if (($input['publicationConsent'] ?? false) !== true) {
            ApiSupport::fail(400, 'Votre accord explicite à la publication du témoignage est requis.');
        }
        if (! empty($input['honeypot']) || ! empty($input['website'])) {
            ApiSupport::fail(400, 'Témoignage invalide.');
        }
        $name = ApiSupport::limited(ApiSupport::text($input, 'name'), 120, 'Le nom');
        $city = ApiSupport::limited(ApiSupport::text($input, 'city'), 120, 'La ville');
        $message = ApiSupport::limited(ApiSupport::text($input, 'message'), 420, 'Le témoignage');
        $rating = $input['rating'] ?? 5;
        if ($name === '' || mb_strlen($message) < 20 || ! is_int($rating) || $rating < 1 || $rating > 5) {
            ApiSupport::fail(400, 'Nom, témoignage et note valides sont obligatoires.');
        }

        return DB::transaction(function () use ($name, $city, $message, $rating): array {
            $timestamp = ApiSupport::isoNow();
            $id = DB::table('testimonials')->insertGetId([
                'customer_name' => $name, 'city' => $city ?: null, 'rating' => $rating,
                'message' => $message, 'approved' => false, 'created_at' => $timestamp,
            ]);
            DB::table('testimonial_publication_consents')->insert([
                'testimonial_id' => $id, 'accepted_at' => $timestamp, 'policy_version' => '2026-09-28',
            ]);

            return $this->testimonialPayload($this->testimonialRow($id));
        });
    }

    public function updateTestimonial(int $id, array $input): array
    {
        return DB::transaction(function () use ($id, $input): array {
            $existing = $this->testimonialRow($id);
            if (! $existing) {
                ApiSupport::fail(404, 'Témoignage introuvable.');
            }
            $name = ApiSupport::limited(ApiSupport::text($input, 'name', $existing->customer_name), 120, 'Le nom');
            $city = ApiSupport::limited(ApiSupport::text($input, 'city', $existing->city ?? ''), 120, 'La ville');
            $message = ApiSupport::limited(ApiSupport::text($input, 'message', $existing->message), 420, 'Le témoignage');
            $rating = $input['rating'] ?? (int) $existing->rating;
            $approved = $input['approved'] ?? (bool) $existing->approved;
            if ($name === '' || mb_strlen($message) < 20 || ! is_int($rating) || $rating < 1 || $rating > 5 || ! is_bool($approved)) {
                ApiSupport::fail(400, 'Témoignage invalide.');
            }
            if ($approved && ! $existing->publication_consent_at) {
                ApiSupport::fail(409, 'Publication impossible : aucun accord de publication enregistré.');
            }
            DB::table('testimonials')->where('id', $id)->update([
                'customer_name' => $name, 'city' => $city ?: null, 'message' => $message,
                'rating' => $rating, 'approved' => $approved,
            ]);

            return $this->testimonialPayload($this->testimonialRow($id));
        });
    }

    public function deleteTestimonial(int $id): void
    {
        if (DB::table('testimonials')->where('id', $id)->delete() !== 1) {
            ApiSupport::fail(404, 'Témoignage introuvable.');
        }
    }

    public function formationRequests(): array
    {
        return DB::table('formation_inscriptions')->orderByDesc('id')->get()
            ->map(fn (object $row): array => $this->formationPayload($row))->all();
    }

    public function consultationRequests(): array
    {
        return DB::table('consultations_bzzworld')->orderByDesc('id')->get()
            ->map(fn (object $row): array => $this->consultationPayload($row))->all();
    }

    public function submitFormation(Request $request): array
    {
        ApiSupport::throttle($request, 'formation-inscription', 12);
        $input = ApiSupport::jsonInput($request);
        ApiSupport::legal($input);
        if (! empty($input['honeypot'])) {
            ApiSupport::fail(400, 'Demande invalide.');
        }
        $name = ApiSupport::limited(ApiSupport::text($input, 'fullName'), 120, 'Le nom');
        $email = ApiSupport::email(ApiSupport::text($input, 'email'));
        $phone = ApiSupport::phone(ApiSupport::text($input, 'phone'), true);
        $type = ApiSupport::limited(ApiSupport::text($input, 'trainingType'), 160, 'Le type de formation');
        $message = ApiSupport::limited(ApiSupport::text($input, 'message'), 2000, 'Le message');
        if ($name === '' || $type === '') {
            ApiSupport::fail(400, 'Nom, téléphone et type de formation sont obligatoires.');
        }

        return DB::transaction(function () use ($name, $email, $phone, $type, $message): array {
            $id = DB::table('formation_inscriptions')->insertGetId([
                'full_name' => $name, 'email' => $email ?: null, 'phone' => $phone,
                'training_type' => $type, 'message' => $message ?: null,
                'created_at' => ApiSupport::isoNow(),
            ]);
            $payload = $this->formationPayload(DB::table('formation_inscriptions')->where('id', $id)->first());
            $this->notifications->enqueue('formation', $payload);

            return $payload;
        });
    }

    public function submitConsultation(Request $request): array
    {
        ApiSupport::throttle($request, 'consultation-demande', 12);
        $input = ApiSupport::jsonInput($request);
        ApiSupport::legal($input);
        if (! empty($input['honeypot'])) {
            ApiSupport::fail(400, 'Demande invalide.');
        }
        $name = ApiSupport::limited(ApiSupport::text($input, 'fullName'), 120, 'Le nom');
        $email = ApiSupport::email(ApiSupport::text($input, 'email'));
        $phone = ApiSupport::phone(ApiSupport::text($input, 'phone'), true);
        $subject = ApiSupport::limited(ApiSupport::text($input, 'subject'), 160, 'Le type de consultation');
        $message = ApiSupport::limited(ApiSupport::text($input, 'message'), 2000, 'Le message');
        [$date, $format] = $this->appointment($input);
        if ($name === '' || $subject === '') {
            ApiSupport::fail(400, 'Nom, téléphone et objet sont obligatoires.');
        }

        return DB::transaction(function () use ($name, $email, $phone, $subject, $message, $date, $format): array {
            $id = DB::table('consultations_bzzworld')->insertGetId([
                'full_name' => $name, 'email' => $email ?: null, 'phone' => $phone,
                'subject' => $subject, 'preferred_date' => $date ?: null,
                'preferred_format' => $format ?: null, 'message' => $message ?: null,
                'created_at' => ApiSupport::isoNow(),
            ]);
            $payload = $this->consultationPayload(DB::table('consultations_bzzworld')->where('id', $id)->first());
            $this->notifications->enqueue('consultation', $payload);

            return $payload;
        });
    }

    private function testimonialRow(int $id): ?object
    {
        return DB::table('testimonials as t')->leftJoin('testimonial_publication_consents as c', 'c.testimonial_id', '=', 't.id')
            ->where('t.id', $id)->select('t.*', 'c.accepted_at as publication_consent_at')->first();
    }

    private function testimonialPayload(object $row): array
    {
        $name = trim((string) $row->customer_name) ?: 'Client E-Digit';

        return [
            'id' => (int) $row->id, 'name' => $name, 'city' => trim((string) ($row->city ?? '')),
            'rating' => max(1, min(5, (int) $row->rating)),
            'avatar' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name) ?: 'ED', 0, 2)),
            'message' => trim((string) $row->message), 'approved' => (bool) $row->approved,
            'hasPublicationConsent' => ! empty($row->publication_consent_at), 'createdAt' => $row->created_at,
        ];
    }

    private function formationPayload(object $row): array
    {
        return [
            'id' => (int) $row->id, 'fullName' => $row->full_name,
            'email' => $row->email ?? '', 'phone' => $row->phone,
            'trainingType' => $row->training_type, 'message' => $row->message ?? '',
            'createdAt' => $row->created_at,
        ];
    }

    private function consultationPayload(object $row): array
    {
        return [
            'id' => (int) $row->id, 'fullName' => $row->full_name,
            'email' => $row->email ?? '', 'phone' => $row->phone,
            'subject' => $row->subject, 'preferredDate' => $row->preferred_date ?? '',
            'preferredFormat' => $row->preferred_format ?? '', 'message' => $row->message ?? '',
            'createdAt' => $row->created_at,
        ];
    }

    private function appointment(array $input): array
    {
        $date = ApiSupport::text($input, 'preferredDate');
        $time = ApiSupport::text($input, 'preferredTime');
        $format = ApiSupport::text($input, 'preferredFormat');
        if (preg_match('/^(\d{4}-\d{2}-\d{2}) à (\d{2}:\d{2})$/uD', $date, $parts)) {
            $date = $parts[1];
            if ($time === '') {
                $time = $parts[2];
            }
        } elseif (preg_match('/^Heure souhaitée : (\d{2}:\d{2})$/uD', $date, $parts)) {
            $date = '';
            if ($time === '') {
                $time = $parts[1];
            }
        }
        if ($date !== '') {
            $zone = new DateTimeZone('Africa/Kinshasa');
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $zone);
            if (! $parsed || $parsed->format('Y-m-d') !== $date || $date < (new DateTimeImmutable('today', $zone))->format('Y-m-d')) {
                ApiSupport::fail(400, 'Choisissez une date valide, aujourd’hui ou ultérieure.');
            }
        }
        if ($time !== '' && ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time)) {
            ApiSupport::fail(400, 'Heure invalide.');
        }
        if (! in_array($format, ['', 'En ligne', 'Téléphone / WhatsApp', 'Présentiel à Kinshasa'], true)) {
            ApiSupport::fail(400, 'Format de rendez-vous invalide.');
        }

        return [$date.($time !== '' ? ($date !== '' ? ' à ' : 'Heure souhaitée : ').$time : ''), $format];
    }
}
