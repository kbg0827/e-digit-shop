<?php

declare(strict_types=1);

function delivery_communes(): array
{
    return ['bandalungwa' => 'Bandalungwa', 'barumbu' => 'Barumbu', 'bumbu' => 'Bumbu',
        'gombe' => 'Gombe', 'kalamu' => 'Kalamu', 'kasa-vubu' => 'Kasa-Vubu',
        'kimbanseke' => 'Kimbanseke', 'kinshasa' => 'Kinshasa', 'kintambo' => 'Kintambo',
        'kisenso' => 'Kisenso', 'lemba' => 'Lemba', 'limete' => 'Limete', 'lingwala' => 'Lingwala',
        'makala' => 'Makala', 'maluku' => 'Maluku', 'masina' => 'Masina', 'matete' => 'Matete',
        'mont-ngafula' => 'Mont-Ngafula', 'ndjili' => 'N’djili', 'ngaba' => 'Ngaba',
        'ngaliema' => 'Ngaliema', 'ngiri-ngiri' => 'Ngiri-Ngiri', 'nsele' => 'N’sele', 'selembao' => 'Selembao'];
}

function delivery_normalize_rate(array $input): array
{
    $id = $input['id'] ?? '';
    if (! is_string($id) || ! isset(delivery_communes()[$id])) {
        throw new InvalidArgumentException('Choisissez une des 24 communes de Kinshasa.');
    }
    $amount = $input['amount'] ?? null;
    if ((! is_int($amount) && ! is_float($amount) && ! is_string($amount)) || ! is_numeric($amount)
        || ! in_array((float) $amount, [5.0, 10.0], true)) {
        throw new InvalidArgumentException('Le tarif doit être de 5 USD ou de 10 USD.');
    }
    $active = $input['active'] ?? true;
    if (! is_bool($active)) {
        throw new InvalidArgumentException('La disponibilité de livraison est invalide.');
    }

    return ['id' => $id, 'commune' => delivery_communes()[$id], 'amount' => (float) $amount,
        'active' => $active, 'city' => 'Kinshasa', 'country' => 'CD', 'market' => 'rdc', 'currency' => 'USD'];
}

function delivery_rate_payload(array $row): array
{
    return ['id' => $row['id'], 'commune' => $row['commune'],
        'amount' => isset($row['amount']) ? (float) $row['amount'] : null,
        'active' => (bool) $row['active'], 'distanceKm' => isset($row['distance_km']) ? (float) $row['distance_km'] : null,
        'city' => 'Kinshasa', 'country' => 'CD', 'market' => 'rdc', 'currency' => 'USD'];
}

/** Resolve delivery from stored tariffs; client-supplied amounts are never used. */
function delivery_quote(array $rates, array $input, string $market): array
{
    $included = $input['includeDelivery'] ?? false;
    if (! is_bool($included)) {
        throw new InvalidArgumentException('Le choix de livraison est invalide.');
    }
    if (! $included) {
        return ['included' => false, 'fee' => 0.0];
    }
    $id = $input['deliveryRateId'] ?? '';
    if (! is_string($id) || $market !== 'rdc') {
        throw new InvalidArgumentException('La livraison par commune est disponible uniquement à Kinshasa, au tarif RDC.');
    }
    foreach ($rates as $rate) {
        if ($rate['id'] !== $id || ! $rate['active']) {
            continue;
        }
        if ($rate['amount'] === null || ! in_array((float) $rate['amount'], [5.0, 10.0], true)) {
            throw new InvalidArgumentException('Le tarif de cette commune doit être confirmé avant de l’inclure.');
        }

        return ['included' => true, 'fee' => (float) $rate['amount'], 'rateId' => $id,
            'commune' => $rate['commune'], 'city' => 'Kinshasa', 'country' => 'CD', 'currency' => 'USD'];
    }

    throw new InvalidArgumentException('Choisissez une commune disponible pour inclure les frais de livraison.');
}
