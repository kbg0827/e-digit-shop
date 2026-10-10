<?php
declare(strict_types=1);
putenv('EDIGIT_ENV_FILE=' . __DIR__ . '/env.testing');
require __DIR__ . '/../includes/seo.php';
require __DIR__ . '/../php-api/catalog.php';
$count = 0;
function site_check(bool $condition, string $label): void {
    global $count;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $count++;
}
$attack = '</script><script>alert("xss")</script>&\'"';
$json = edigit_json_ld(['name' => $attack]);
site_check(!str_contains($json, '<') && !str_contains($json, '>'), 'JSON-LD cannot close script');
site_check(json_decode($json, true)['name'] === $attack, 'JSON-LD preserves data');
site_check(strlen(base64_decode(edigit_csp_nonce(), true)) === 24, 'CSP nonce entropy');
site_check(edigit_csp_nonce() === edigit_csp_nonce(), 'one nonce per response');
foreach (['javascript:alert(1)', '//evil.test/image.png', 'http://evil.test/x', 'https://user:pass@example.test/x', 'img/../secret.png', 'img/%2e%2e/secret.png', "img/a\\b.png", "https://example.test/a\n"] as $url) {
    // A trailing newline is stripped before validation; internal controls must not pass.
    if (str_ends_with($url, "\n")) $url = "https://example.test/a\nb";
    site_check(catalog_public_url($url, true) === '', 'reject unsafe URL');
}
site_check(catalog_public_url('https://example.test/source') === 'https://example.test/source', 'HTTPS source');
site_check(catalog_public_url('img/products/angel-moon.jpg', true) !== '', 'local image');
foreach (load_seed_catalog()['products'] as $product) normalize_product($product);
site_check(count(load_seed_catalog()['products']) > 10, 'seed catalogue readable');
foreach ([['image' => 'javascript:alert(1)'], ['sourceUrl' => 'data:text/html,x'], ['name' => []], ['highlights' => [['x']]]] as $payload) {
    try { normalize_product($payload); throw new RuntimeException('Unsafe product accepted'); }
    catch (ApiException $exception) { site_check($exception->status === 400, 'invalid product rejected'); }
}
echo "$count site security checks passed.\n";
