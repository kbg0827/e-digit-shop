<?php

declare(strict_types=1);

require_once __DIR__.'/../php-api/promotions.php';

$offers = promotion_seed_discounts();
$fixtures = [];
$checks = 0;
foreach (promotion_countries() as $country => $info) {
    foreach ([0, 99, 100, 199, 200, 250, 299, 300] as $bv) {
        foreach (['2026-10-31T12:00:00Z', '2026-11-01T12:00:00Z', '2026-11-10T12:00:00Z', '2026-11-11T12:00:00Z'] as $time) {
            $context = ['country' => $country, 'market' => $info['market'], 'bv' => $bv];
            $result = promotion_pricing($offers, $context, 260, '', new DateTimeImmutable($time));
            $expected = $bv >= 100 && $time >= '2026-11-01' && $time < '2026-11-11' && !in_array($country, ['US', 'FR', 'BE'], true);
            if (count($result['gifts']) !== ($expected ? 1 : 0) || ($expected && $result['gifts'][0]['quantity'] !== (int) floor($bv / 100)) || $result['amount'] !== 0.0) {
                throw new RuntimeException("Unexpected gift: {$country}, {$bv}, {$time}");
            }
            $checks++;
            $fixtures[] = compact('context', 'time', 'result');
        }
    }
}
$context = ['country' => 'CD', 'market' => 'rdc', 'bv' => 100];
foreach (['2026-10-31T22:59:59Z' => 0, '2026-10-31T23:00:00Z' => 1, '2026-11-10T22:59:59Z' => 1, '2026-11-10T23:00:00Z' => 0] as $time => $expected) {
    $result = promotion_pricing($offers, $context, 260, '', new DateTimeImmutable($time));
    if (count($result['gifts']) !== $expected) throw new RuntimeException('Country midnight boundary failed.');
    $checks++;
    $fixtures[] = compact('context', 'time', 'result');
}
foreach ([['market' => 'usa'], ['country' => '']] as $change) {
    $result = promotion_pricing($offers, array_replace($context, $change), 260, $offers[0]['code'], new DateTimeImmutable('2026-11-06T12:00:00Z'));
    if ($result['gifts'] !== []) throw new RuntimeException('Invalid eligibility was accepted.');
    $checks++;
}
$legacyOffers = $offers;
$legacyOffers[0]['rules']['distributorOnly'] = true;
$result = promotion_pricing($legacyOffers, $context + ['containsQuote' => true], 260, '', new DateTimeImmutable('2026-11-06T12:00:00Z'));
if (count($result['gifts']) !== 1) throw new RuntimeException('A legacy distributor flag or a quoted price still blocks country/BV eligibility.');
$checks++;
foreach ([['startsOn' => '2026-02-30'], ['endsOn' => 'bad'], ['startsOn' => '2026-11-10', 'endsOn' => '2026-11-01'], ['countries' => ['afrique']], ['minBv' => -1], ['automatic' => 'yes']] as $rules) {
    try { promotion_normalize_rules($rules); } catch (InvalidArgumentException) { $checks++; continue; }
    throw new RuntimeException('Invalid promotion rules were accepted.');
}
echo in_array('--fixtures', $argv, true) ? json_encode(['offers' => $offers, 'countries' => promotion_countries(), 'fixtures' => $fixtures], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : "{$checks} promotion checks passed.\n";
