<?php

declare(strict_types=1);

require_once __DIR__.'/../php-api/delivery.php';

$seed = json_decode(file_get_contents(__DIR__.'/../php-api/delivery-zones.json'), true, 512, JSON_THROW_ON_ERROR);
$checks = 0;
foreach ($seed['rates'] as $rate) {
    if (!isset(delivery_communes()[$rate['id']]) || $rate['amount'] !== ($rate['distanceKm'] <= 10 ? 5 : 10)) {
        throw new RuntimeException('The 24-commune delivery grid is inconsistent.');
    }
    $normalized = delivery_normalize_rate($rate);
    $quote = delivery_quote([$normalized], ['includeDelivery' => true, 'deliveryRateId' => $rate['id'], 'deliveryFee' => -1000], 'rdc');
    if ($quote['fee'] !== (float) $rate['amount'] || $quote['commune'] !== $rate['commune']) {
        throw new RuntimeException('Client data changed the server delivery rate.');
    }
    $checks += 2;
}
if (count($seed['rates']) !== 24 || count(array_unique(array_column($seed['rates'], 'id'))) !== 24) {
    throw new RuntimeException('The delivery grid must contain exactly 24 distinct communes.');
}
$checks++;
foreach ([['includeDelivery' => true], ['includeDelivery' => 'true'], ['includeDelivery' => true, 'deliveryRateId' => ['bad']], ['includeDelivery' => true, 'deliveryRateId' => 'outside']] as $input) {
    try { delivery_quote($seed['rates'], $input, 'rdc'); } catch (InvalidArgumentException) { $checks++; continue; }
    throw new RuntimeException('An invalid delivery selection was accepted.');
}
foreach (['usa', 'afrique', 'europe'] as $market) {
    try { delivery_quote($seed['rates'], ['includeDelivery' => true, 'deliveryRateId' => 'gombe'], $market); } catch (InvalidArgumentException) { $checks++; continue; }
    throw new RuntimeException('A Kinshasa delivery fee was applied to another country market.');
}
if (delivery_quote([], [], 'rdc') !== ['included' => false, 'fee' => 0.0]) {
    throw new RuntimeException('Optional delivery was incorrectly charged.');
}
$checks++;
echo "{$checks} delivery rate and validation checks passed.\n";
