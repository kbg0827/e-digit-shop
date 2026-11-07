<?php

declare(strict_types=1);

/** Countries determine campaign eligibility and local expiry dates. */
function promotion_countries(): array
{
    return [
        'CD' => ['label' => 'RDC', 'timezone' => 'Africa/Kinshasa', 'market' => 'rdc'],
        'CI' => ['label' => 'Côte d’Ivoire', 'timezone' => 'Africa/Abidjan', 'market' => 'afrique'],
        'ML' => ['label' => 'Mali', 'timezone' => 'Africa/Bamako', 'market' => 'afrique'],
        'GN' => ['label' => 'Guinée', 'timezone' => 'Africa/Conakry', 'market' => 'afrique'],
        'SN' => ['label' => 'Sénégal', 'timezone' => 'Africa/Dakar', 'market' => 'afrique'],
        'TG' => ['label' => 'Togo', 'timezone' => 'Africa/Lome', 'market' => 'afrique'],
        'BJ' => ['label' => 'Bénin', 'timezone' => 'Africa/Porto-Novo', 'market' => 'afrique'],
        'GH' => ['label' => 'Ghana', 'timezone' => 'Africa/Accra', 'market' => 'afrique'],
        'UG' => ['label' => 'Ouganda', 'timezone' => 'Africa/Kampala', 'market' => 'afrique'],
        'CM' => ['label' => 'Cameroun', 'timezone' => 'Africa/Douala', 'market' => 'afrique'],
        'CG' => ['label' => 'Congo', 'timezone' => 'Africa/Brazzaville', 'market' => 'afrique'],
        'GA' => ['label' => 'Gabon', 'timezone' => 'Africa/Libreville', 'market' => 'afrique'],
        'TD' => ['label' => 'Tchad', 'timezone' => 'Africa/Ndjamena', 'market' => 'afrique'],
        'US' => ['label' => 'USA', 'timezone' => 'America/New_York', 'market' => 'usa'],
        'FR' => ['label' => 'France', 'timezone' => 'Europe/Paris', 'market' => 'europe'],
        'BE' => ['label' => 'Belgique', 'timezone' => 'Europe/Brussels', 'market' => 'europe'],
    ];
}

function promotion_seed_discounts(): array
{
    $offers = [
        ['FLASH-ALPHAMETA-NOV26', '1 carton d’AlphaMeta', ['CD', 'CI', 'ML', 'GN', 'SN', 'TG', 'BJ', 'GH']],
        ['FLASH-ALPHAVMAX-NOV26', '1 boîte d’AlphaVmax', ['UG']],
        ['FLASH-ZENBRU-NOV26', '1 set de Café ZenBru', ['CM', 'CG', 'GA', 'TD']],
    ];

    return array_map(static fn (array $offer): array => [
        'code' => $offer[0], 'type' => 'gift', 'value' => 1, 'active' => true,
        'note' => 'Vente flash du 1er au 10 novembre 2026 — 100 BV sur un seul reçu.',
        'rules' => ['automatic' => true, 'countries' => $offer[2], 'minBv' => 100,
            'startsOn' => '2026-11-01', 'endsOn' => '2026-11-10',
            'gift' => $offer[1]],
    ], $offers);
}

/** Reject incomplete or malformed constraints rather than silently broadening an offer. */
function promotion_normalize_rules(mixed $rules): array
{
    if (! is_array($rules)) {
        throw new InvalidArgumentException('Les conditions de promotion doivent être un objet.');
    }
    $countries = $rules['countries'] ?? [];
    if (! is_array($countries) || ! array_is_list($countries)) {
        throw new InvalidArgumentException('Les pays de promotion doivent être une liste de codes ISO.');
    }
    foreach ($countries as $country) {
        if (! is_string($country) || ! isset(promotion_countries()[$country])) {
            throw new InvalidArgumentException('Pays de promotion inconnu.');
        }
    }
    foreach (['startsOn', 'endsOn'] as $field) {
        $date = $rules[$field] ?? '';
        $parsed = is_string($date) && $date !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if (! is_string($date) || ($date !== '' && (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            || ! $parsed || $parsed->format('Y-m-d') !== $date))) {
            throw new InvalidArgumentException('Date de promotion invalide.');
        }
    }
    if (! empty($rules['startsOn']) && ! empty($rules['endsOn']) && $rules['endsOn'] < $rules['startsOn']) {
        throw new InvalidArgumentException('La fin de promotion doit suivre son début.');
    }
    $minBv = $rules['minBv'] ?? 0;
    if (! is_numeric($minBv) || ! is_finite((float) $minBv) || (float) $minBv < 0) {
        throw new InvalidArgumentException('Seuil BV invalide.');
    }
    foreach (['automatic'] as $field) {
        if (isset($rules[$field]) && ! is_bool($rules[$field])) {
            throw new InvalidArgumentException('Option de promotion invalide.');
        }
    }
    $gift = $rules['gift'] ?? '';
    if (! is_string($gift) || mb_strlen($gift) > 255) {
        throw new InvalidArgumentException('Cadeau invalide.');
    }

    return ['automatic' => $rules['automatic'] ?? false, 'countries' => array_values(array_unique($countries)),
        'minBv' => (float) $minBv, 'startsOn' => $rules['startsOn'] ?? '', 'endsOn' => $rules['endsOn'] ?? '',
        'gift' => trim($gift)];
}

function promotion_decode_rules(mixed $rules): array
{
    return promotion_normalize_rules(is_string($rules) ? json_decode($rules, true, 512, JSON_THROW_ON_ERROR) : ($rules ?? []));
}

function promotion_eligible(array $offer, array $context, ?DateTimeImmutable $now = null): bool
{
    if (empty($offer['active'])) {
        return false;
    }
    $rules = promotion_decode_rules($offer['rules'] ?? []);
    $country = $context['country'] ?? '';
    $countryInfo = promotion_countries()[$country] ?? null;
    if ($rules['countries'] !== [] && (! $countryInfo || ! in_array($country, $rules['countries'], true)
        || $countryInfo['market'] !== ($context['market'] ?? ''))) {
        return false;
    }
    if ((float) ($context['bv'] ?? 0) < $rules['minBv']) {
        return false;
    }
    $today = ($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone($countryInfo['timezone'] ?? 'Africa/Lagos'))->format('Y-m-d');

    return ($rules['startsOn'] === '' || $today >= $rules['startsOn'])
        && ($rules['endsOn'] === '' || $today <= $rules['endsOn']);
}

/** Format the quantity without changing historical order snapshots. */
function promotion_gift_label(string $gift, int $quantity): string
{
    if ($quantity <= 1) {
        return $gift;
    }
    if (preg_match('/^1 (carton|boîte|set)(?=\s|$)/u', $gift)) {
        return preg_replace_callback('/^1 (carton|boîte|set)(?=\s|$)/u',
            static fn (array $match): string => $quantity.' '.$match[1].'s', $gift);
    }

    return $quantity.' × '.$gift;
}

/** One monetary discount, plus a gift for each complete BV threshold. */
function promotion_pricing(array $offers, array $context, float $subtotal, string $requestedCode = '', ?DateTimeImmutable $now = null): array
{
    $result = ['code' => '', 'amount' => 0.0, 'gifts' => []];
    foreach ($offers as $offer) {
        $rules = promotion_decode_rules($offer['rules'] ?? []);
        if ((! $rules['automatic'] && $offer['code'] !== $requestedCode) || ! promotion_eligible($offer, $context, $now)) {
            continue;
        }
        if ($offer['type'] === 'gift') {
            $quantity = $rules['minBv'] > 0 ? (int) floor((float) ($context['bv'] ?? 0) / $rules['minBv']) : 1;
            $result['gifts'][] = ['code' => $offer['code'], 'label' => promotion_gift_label($rules['gift'], $quantity), 'quantity' => $quantity];

            continue;
        }
        $amount = round(min($subtotal, $offer['type'] === 'fixed' ? (float) $offer['value'] : $subtotal * (float) $offer['value'] / 100), 2);
        if ($amount > $result['amount']) {
            $result['code'] = $offer['code'];
            $result['amount'] = $amount;
        }
    }

    return $result;
}
