<?php

namespace App\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class ApiSupport
{
    public static function jsonInput(Request $request, bool $allowList = false, int $maximumBytes = 1048576): array
    {
        $contentType = strtolower(trim(explode(';', (string) $request->header('Content-Type', ''))[0]));
        if ($contentType !== 'application/json') {
            self::fail(415, 'Le type application/json est requis.');
        }
        $raw = $request->getContent();
        if (strlen($raw) > $maximumBytes) {
            self::fail(413, 'Requête trop volumineuse.');
        }
        if (trim($raw) === '') {
            return [];
        }
        try {
            $decoded = json_decode($raw, false, 64, JSON_THROW_ON_ERROR);
            if (! $decoded instanceof \stdClass && ! ($allowList && is_array($decoded))) {
                self::fail(400, 'Un objet JSON est requis.');
            }

            return json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            self::fail(400, 'JSON invalide.');
        }
    }

    public static function fail(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }

    public static function text(array $input, string $key, string $default = ''): string
    {
        return trim(self::rawText($input, $key, $default));
    }

    public static function rawText(array $input, string $key, string $default = ''): string
    {
        $value = $input[$key] ?? $default;
        if (! is_string($value) || str_contains($value, "\0")) {
            self::fail(400, 'Le champ '.$key.' doit être du texte.');
        }

        return $value;
    }

    public static function limited(string $value, int $limit, string $label): string
    {
        if (mb_strlen($value) > $limit) {
            self::fail(400, $label.' est trop long.');
        }

        return $value;
    }

    public static function legal(array $input): void
    {
        if (($input['legalAccepted'] ?? false) !== true) {
            self::fail(400, 'Vous devez accepter les conditions et la politique de confidentialité.');
        }
    }

    public static function email(string $email, bool $required = false): string
    {
        $email = mb_strtolower(trim($email));
        if (($required && $email === '') || strlen($email) > 255 || ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            self::fail(400, 'Email invalide.');
        }

        return $email;
    }

    public static function phone(string $phone, bool $required = false): string
    {
        $phone = trim($phone);
        if ($phone === '' && ! $required) {
            return '';
        }
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if (! preg_match('/^\+?[0-9\s().-]+$/D', $phone) || strlen($phone) > 32 || strlen($digits) < 6 || strlen($digits) > 15) {
            self::fail(400, 'Entrez un numéro de téléphone valide (6 à 15 chiffres).');
        }

        return $phone;
    }

    public static function password(string $password, bool $creating = false): string
    {
        if (strlen($password) > 72 || str_contains($password, "\0")) {
            self::fail(400, 'Le mot de passe doit contenir au maximum 72 octets et aucun caractère nul.');
        }
        if ($creating && mb_strlen($password) < 10) {
            self::fail(400, 'Le mot de passe doit contenir au moins 10 caractères.');
        }

        return $password;
    }

    public static function number(mixed $value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return is_finite($number) ? $number : null;
    }

    public static function numericField(array $input, string $key): ?float
    {
        $value = $input[$key] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if ((! is_int($value) && ! is_float($value) && ! is_string($value)) || ! is_numeric($value) || ! is_finite((float) $value)) {
            self::fail(400, 'Le champ '.$key.' doit être un nombre.');
        }

        return (float) $value;
    }

    public static function booleanField(array $input, string $key, bool $default = true): bool
    {
        $value = $input[$key] ?? $default;
        if (! is_bool($value)) {
            self::fail(400, 'Le champ '.$key.' doit être un booléen.');
        }

        return $value;
    }

    public static function code(string $value): string
    {
        return strtoupper(preg_replace('/\s+/', '-', trim($value)) ?? '');
    }

    public static function integer(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_INT) === false ? null : (int) $value;
    }

    public static function positiveId(string $value): int
    {
        if (! preg_match('/^[1-9][0-9]{0,18}$/D', $value) || (string) (int) $value !== $value) {
            self::fail(400, 'Identifiant invalide.');
        }

        return (int) $value;
    }

    public static function throttle(Request $request, string $scope, int $maximum): void
    {
        $key = hash('sha256', $scope.'|'.($request->ip() ?? 'unknown'));
        $seconds = max(1, (int) env('RATE_LIMIT_WINDOW_SECONDS', 60));
        if (RateLimiter::tooManyAttempts($key, $maximum)) {
            self::fail(429, 'Trop de tentatives. Réessaie plus tard.');
        }
        RateLimiter::hit($key, $seconds);
    }

    public static function isoNow(): string
    {
        return gmdate('Y-m-d\TH:i:s\Z');
    }
}
