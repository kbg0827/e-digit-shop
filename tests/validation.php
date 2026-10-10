<?php
declare(strict_types=1);
putenv('EDIGIT_ENV_FILE=' . __DIR__ . '/env.testing');
require __DIR__ . '/../php-api/helpers.php';
$passed = 0;
function check(bool $condition, string $name): void {
    global $passed;
    if (!$condition) throw new RuntimeException('FAIL: ' . $name);
    $passed++;
}
function rejected(callable $call, string $name, int $status = 400): void {
    try { $call(); } catch (ApiException $e) { check($e->status === $status, $name); return; }
    throw new RuntimeException('Accepted invalid input: ' . $name);
}
foreach (['+243 827 712 926', '(123) 456-7890', '123456'] as $phone) validate_contact_phone($phone, true);
foreach (['', 'abcdef', '------', '12345', '+1234567890123456', '123<script>456'] as $phone) rejected(fn() => validate_contact_phone($phone, true), 'phone ' . $phone);
validate_contact_email('client@example.com', true);
validate_contact_email('');
rejected(fn() => validate_contact_email('client-at-example.com'), 'invalid email');
rejected(fn() => validate_contact_email(str_repeat('a', 260) . '@example.com'), 'oversized email');
validate_customer_fields(['firstName' => '']);
rejected(fn() => validate_customer_fields(['firstName' => ''], true), 'required name');
rejected(fn() => validate_customer_fields(['firstName' => str_repeat('é', 121)]), 'unicode name length');
rejected(fn() => validate_customer_fields(['address1' => str_repeat('a', 256)]), 'address length');
rejected(fn() => validate_customer_fields(['city' => []]), 'array input');
foreach (['yesterday', '2099-02-30', '2001-01-01', '2099-01-01junk'] as $date) rejected(fn() => validated_appointment(['preferredDate' => $date]), 'date ' . $date);
rejected(fn() => validated_appointment(['preferredTime' => '25:00']), 'invalid time');
rejected(fn() => validated_appointment(['preferredFormat' => 'arbitrary']), 'invalid format');
check(validated_appointment(['preferredDate' => '2099-12-01', 'preferredTime' => '10:30', 'preferredFormat' => 'En ligne']) === ['2099-12-01 à 10:30', 'En ligne'], 'date and time');
check(validated_appointment(['preferredDate' => '2099-12-01 à 10:30'])[0] === '2099-12-01 à 10:30', 'cached client compatibility');
check(validated_appointment(['preferredTime' => '09:00'])[0] === 'Heure souhaitée : 09:00', 'time without date');
$scope = 'test-' . bin2hex(random_bytes(8));
enforce_rate_limit($scope, 1);
rejected(fn() => enforce_rate_limit($scope, 1), 'rate limit', 429);
echo "$passed validation checks passed.\n";
