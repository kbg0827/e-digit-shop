<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/promotions.php';
require_once __DIR__ . '/delivery.php';
require_once __DIR__ . '/assistant.php';

function read_js_assignment(string $source, string $name): array
{
    $marker = 'window.' . $name . ' =';
    $start = strpos($source, $marker);
    if ($start === false) {
        throw new RuntimeException("Variable JavaScript {$name} introuvable.");
    }
    $start += strlen($marker);
    while (isset($source[$start]) && ctype_space($source[$start])) {
        $start++;
    }

    $opening = $source[$start] ?? '';
    $closing = $opening === '{' ? '}' : ($opening === '[' ? ']' : '');
    if ($closing === '') {
        throw new RuntimeException("Valeur JavaScript {$name} invalide.");
    }

    $depth = 0;
    $inString = false;
    $escape = false;
    $length = strlen($source);
    for ($index = $start; $index < $length; $index++) {
        $char = $source[$index];
        if ($inString) {
            if ($escape) {
                $escape = false;
            } elseif ($char === '\\') {
                $escape = true;
            } elseif ($char === '"') {
                $inString = false;
            }
            continue;
        }
        if ($char === '"') {
            $inString = true;
        } elseif ($char === $opening) {
            $depth++;
        } elseif ($char === $closing) {
            $depth--;
            if ($depth === 0) {
                $body = substr($source, $start, $index - $start + 1);
                $body = preg_replace(
                    '/([{\[,]\s*)([A-Za-z_][A-Za-z0-9_]*)\s*:/',
                    '$1"$2":',
                    $body
                ) ?? $body;
                $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($decoded)) {
                    throw new RuntimeException("Variable JavaScript {$name} invalide.");
                }
                return $decoded;
            }
        }
    }

    throw new RuntimeException("Impossible de lire {$name}.");
}

function load_seed_catalog(): array
{
    $defaults = [
        'config' => [
            'currency' => 'USD',
            'defaultMarket' => 'rdc',
            'deliveryFee' => 0,
            'whatsappNumber' => '+243849268413',
            'orderEmail' => 'centreeaide@gmail.com',
        ],
        'markets' => [[
            'id' => 'rdc',
            'label' => 'RDC',
            'country' => 'République démocratique du Congo',
            'currency' => 'USD',
            'currencyLabel' => 'USD',
        ]],
        'categories' => [['id' => 'nutrition', 'label' => 'Nutrition']],
        'products' => [],
    ];

    $path = dirname(__DIR__) . '/js/bzzworld-products.js';
    $source = file_get_contents($path);
    if ($source === false) {
        return $defaults;
    }

    try {
        return [
            'config' => read_js_assignment($source, 'BZZWORLD_STORE_CONFIG'),
            'markets' => read_js_assignment($source, 'BZZWORLD_MARKETS'),
            'categories' => read_js_assignment($source, 'BZZWORLD_CATEGORIES'),
            'products' => read_js_assignment($source, 'BZZWORLD_PRODUCTS'),
        ];
    } catch (Throwable $exception) {
        error_log('[seed] ' . $exception->getMessage());
        return $defaults;
    }
}

function save_settings(PDO $pdo, array $config): void
{
    $statement = $pdo->prepare(
        'INSERT INTO settings (`key`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
    );
    foreach ($config as $key => $value) {
        $statement->execute([(string) $key, json_encode($value, JSON_UNESCAPED_UNICODE)]);
    }
}

function ensure_category(PDO $pdo, string $id, ?string $label = null): void
{
    $statement = $pdo->prepare(
        'INSERT INTO categories (id, label) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE label = VALUES(label)'
    );
    $statement->execute([$id, $label ?: ucfirst($id)]);
}

function normalize_product(array $payload, int $sortOrder = 0): array
{
    validate_text_inputs($payload, ['id', 'name', 'category', 'badge', 'priceLabel', 'price_label', 'stock', 'image', 'sourceUrl', 'source_url', 'short', 'description']);
    foreach (['name' => 255, 'category' => 100, 'badge' => 255, 'stock' => 255, 'short' => 2000, 'description' => 20000, 'image' => 2048, 'sourceUrl' => 2048, 'source_url' => 2048] as $field => $limit) {
        require_text_length(input_text($payload, $field), $limit, $field);
    }
    $name = trim((string) ($payload['name'] ?? 'Produit E-Digit'));
    $id = slugify((string) ($payload['id'] ?? $name));
    $category = trim((string) ($payload['category'] ?? 'nutrition')) ?: 'nutrition';
    $price = optional_float($payload['price'] ?? null);
    $prices = $payload['prices'] ?? $payload['priceByMarket'] ?? [];
    $cleanPrices = [];
    if (is_array($prices)) {
        foreach ($prices as $market => $amount) {
            $number = optional_float($amount);
            if ($number !== null) {
                $cleanPrices[(string) $market] = $number;
            }
        }
    }
    if ($price !== null && !array_key_exists('rdc', $cleanPrices)) {
        $cleanPrices['rdc'] = $price;
    }

    $highlights = $payload['highlights'] ?? [];
    if (is_string($highlights)) {
        $highlights = preg_split('/\r?\n/', $highlights) ?: [];
    }
    if (!is_array($highlights)) {
        fail(400, 'Les points clés doivent être une liste.');
    }
    if (count($highlights) > 50) fail(400, 'Trop de points clés.');
    foreach ($highlights as $highlight) {
        if (!is_string($highlight)) fail(400, 'Chaque point clé doit être du texte.');
        require_text_length($highlight, 1000, 'Point clé');
    }
    $image = trim(input_text($payload, 'image'));
    $sourceUrl = trim(input_text($payload, 'sourceUrl', input_text($payload, 'source_url')));
    if ($image !== '' && catalog_public_url($image, true) === '') fail(400, 'URL image invalide : utilisez img/ ou HTTPS.');
    if ($sourceUrl !== '' && catalog_public_url($sourceUrl) === '') fail(400, 'Le lien source doit être une page du site ou une URL HTTPS sans identifiants.');

    return [
        'id' => $id,
        'name' => $name,
        'category' => $category,
        'badge' => trim((string) ($payload['badge'] ?? '')) ?: null,
        'price' => $price,
        'priceLabel' => trim((string) ($payload['priceLabel'] ?? $payload['price_label'] ?? '')),
        'bv' => optional_float($payload['bv'] ?? null),
        'quantity' => optional_int($payload['quantity'] ?? null),
        'stock' => trim((string) ($payload['stock'] ?? 'À confirmer')),
        'image' => $image,
        'sourceUrl' => $sourceUrl,
        'short' => trim((string) ($payload['short'] ?? '')),
        'description' => trim((string) ($payload['description'] ?? '')),
        'active' => truthy($payload['active'] ?? null, true),
        'prices' => $cleanPrices,
        'highlights' => array_values(array_filter(array_map(
            static fn($item): string => trim((string) $item),
            $highlights
        ))),
        'composition' => normalize_product_composition($payload['composition'] ?? []),
        'sortOrder' => (int) ($payload['sortOrder'] ?? $payload['sort_order'] ?? $sortOrder),
    ];
}

function catalog_public_url(string $value, bool $allowLocalImage = false): string
{
    $value = trim($value);
    if ($value === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) return '';
    if (!$allowLocalImage && preg_match('#^(?:\./)?(?:consultation|livres-ebooks|formations|consultations|shop|contact)\.php$#D', $value)) return $value;
    if ($allowLocalImage && preg_match('#^(?:\./)?img/[a-zA-Z0-9_./%-]+\.(?:png|jpe?g|webp|gif|svg|ico)$#D', $value)) {
        $decoded = rawurldecode($value);
        if (!preg_match('#(?:^|/)\.\.(?:/|$)#', $decoded) && !preg_match('/[\x00-\x20\x7f\\\\]/', $decoded)) return $value;
        return '';
    }
    $parts = parse_url($value);
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
        || filter_var($value, FILTER_VALIDATE_URL) === false) return '';
    return $value;
}

function upsert_product(PDO $pdo, array $payload, int $sortOrder = 0): array
{
    $product = normalize_product($payload, $sortOrder);
    ensure_category($pdo, $product['category']);
    $timestamp = now_iso();
    $statement = $pdo->prepare(
        'INSERT INTO products (
            id, name, category, badge, price, price_label, bv, quantity, stock,
            image, source_url, short, description, active, sort_order, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            name = VALUES(name), category = VALUES(category), badge = VALUES(badge),
            price = VALUES(price), price_label = VALUES(price_label), bv = VALUES(bv),
            quantity = VALUES(quantity), stock = VALUES(stock), image = VALUES(image),
            source_url = VALUES(source_url), short = VALUES(short),
            description = VALUES(description), active = VALUES(active),
            sort_order = VALUES(sort_order), updated_at = VALUES(updated_at)'
    );
    $statement->execute([
        $product['id'], $product['name'], $product['category'], $product['badge'],
        $product['price'], $product['priceLabel'], $product['bv'], $product['quantity'],
        $product['stock'], $product['image'], $product['sourceUrl'], $product['short'],
        $product['description'], $product['active'] ? 1 : 0, $product['sortOrder'],
        $timestamp, $timestamp,
    ]);

    $pdo->prepare('DELETE FROM product_prices WHERE product_id = ?')->execute([$product['id']]);
    $priceStatement = $pdo->prepare(
        'INSERT INTO product_prices (product_id, market_id, amount) VALUES (?, ?, ?)'
    );
    foreach ($product['prices'] as $market => $amount) {
        $priceStatement->execute([$product['id'], $market, $amount]);
    }

    $pdo->prepare('DELETE FROM product_highlights WHERE product_id = ?')->execute([$product['id']]);
    $highlightStatement = $pdo->prepare(
        'INSERT INTO product_highlights (product_id, position, text) VALUES (?, ?, ?)'
    );
    foreach ($product['highlights'] as $position => $text) {
        $highlightStatement->execute([$product['id'], $position, $text]);
    }

    $composition = $product['composition'];
    if (array_filter($composition, static fn(string $value): bool => $value !== '') !== []) {
        $compositionStatement = $pdo->prepare(
            'INSERT INTO product_compositions (
                product_id, official_ingredients, active_ingredients, serving_info,
                allergens, precautions, source_url, verified_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                official_ingredients = VALUES(official_ingredients),
                active_ingredients = VALUES(active_ingredients), serving_info = VALUES(serving_info),
                allergens = VALUES(allergens), precautions = VALUES(precautions),
                source_url = VALUES(source_url), verified_at = VALUES(verified_at),
                updated_at = VALUES(updated_at)'
        );
        $compositionStatement->execute([
            $product['id'], $composition['officialIngredients'], $composition['activeIngredients'],
            $composition['servingInfo'], $composition['allergens'], $composition['precautions'],
            $composition['sourceUrl'], $composition['verifiedAt'], $timestamp,
        ]);
    } else {
        $pdo->prepare('DELETE FROM product_compositions WHERE product_id = ?')->execute([$product['id']]);
    }

    return $product;
}

function normalize_discount(array $payload): array
{
    return [
        'code' => normalize_code($payload['code'] ?? ''),
        'type' => in_array($payload['type'] ?? '', ['fixed', 'gift'], true) ? $payload['type'] : 'percent',
        'rules' => promotion_normalize_rules($payload['rules'] ?? []),
        'value' => max(optional_float($payload['value'] ?? null) ?? 0, 0),
        'note' => trim((string) ($payload['note'] ?? '')),
        'active' => truthy($payload['active'] ?? null, true),
    ];
}

function upsert_discount(PDO $pdo, array $payload): array
{
    try {
        $discount = normalize_discount($payload);
    } catch (InvalidArgumentException $exception) {
        fail(400, $exception->getMessage());
    }
    if ($discount['type'] === 'gift' && $discount['rules']['gift'] === '') {
        fail(400, 'Le cadeau de la promotion est obligatoire.');
    }
    if ($discount['code'] === '' || $discount['value'] <= 0) {
        fail(400, 'Code promotionnel invalide.');
    }
    if ($discount['type'] === 'percent' && $discount['value'] > 100) {
        fail(400, 'Un pourcentage ne peut pas dépasser 100.');
    }
    $timestamp = now_iso();
    $statement = $pdo->prepare(
        'INSERT INTO discounts (code, type, value, note, active, rules, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE type = VALUES(type), value = VALUES(value),
         note = VALUES(note), active = VALUES(active), rules = VALUES(rules), updated_at = VALUES(updated_at)'
    );
    $statement->execute([
        $discount['code'], $discount['type'], $discount['value'], $discount['note'],
        $discount['active'] ? 1 : 0, json_encode($discount['rules'], JSON_UNESCAPED_UNICODE), $timestamp, $timestamp,
    ]);
    return $discount;
}

function seed_database(PDO $pdo, bool $clearProducts = false): void
{
    $seed = load_seed_catalog();
    if ($clearProducts) {
        $pdo->exec('DELETE FROM product_compositions');
        $pdo->exec('DELETE FROM product_highlights');
        $pdo->exec('DELETE FROM product_prices');
        $pdo->exec('DELETE FROM products');
        $pdo->exec('DELETE FROM categories');
        $pdo->exec('DELETE FROM markets');
    }

    save_settings($pdo, $seed['config']);
    foreach ($seed['categories'] as $category) {
        ensure_category($pdo, (string) $category['id'], (string) $category['label']);
    }

    $marketStatement = $pdo->prepare(
        'INSERT INTO markets (id, label, country, currency, currency_label)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE label = VALUES(label), country = VALUES(country),
         currency = VALUES(currency), currency_label = VALUES(currency_label)'
    );
    foreach ($seed['markets'] as $market) {
        $currency = (string) ($market['currency'] ?? 'USD');
        $marketStatement->execute([
            $market['id'], $market['label'], $market['country'] ?? null, $currency,
            $market['currencyLabel'] ?? $currency,
        ]);
    }

    foreach ($seed['products'] as $index => $product) {
        upsert_product($pdo, $product, $index * 10);
    }
}

function ensure_seeded(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    if ($count === 0) {
        transaction($pdo, static fn() => seed_database($pdo));
    }
}

function catalog_products(PDO $pdo, bool $includeInactive = false): array
{
    $sql = 'SELECT * FROM products';
    if (!$includeInactive) {
        $sql .= ' WHERE active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, name ASC';
    $rows = $pdo->query($sql)->fetchAll();
    if ($rows === []) {
        return [];
    }

    $activeFilter = $includeInactive ? '' : ' WHERE p.active = 1';
    $pricesByProduct = [];
    $priceRows = $pdo->query(
        'SELECT pp.product_id, pp.market_id, pp.amount FROM product_prices AS pp'
        . ' INNER JOIN products AS p ON p.id = pp.product_id' . $activeFilter
    )->fetchAll();
    foreach ($priceRows as $price) {
        $pricesByProduct[$price['product_id']][$price['market_id']] = (float) $price['amount'];
    }

    $highlightsByProduct = [];
    $highlightRows = $pdo->query(
        'SELECT ph.product_id, ph.text FROM product_highlights AS ph'
        . ' INNER JOIN products AS p ON p.id = ph.product_id' . $activeFilter
        . ' ORDER BY ph.product_id, ph.position ASC'
    )->fetchAll();
    foreach ($highlightRows as $highlight) {
        $highlightsByProduct[$highlight['product_id']][] = $highlight['text'];
    }

    $compositionsByProduct = [];
    try {
        $compositionRows = $pdo->query(
            'SELECT pc.product_id, pc.official_ingredients, pc.active_ingredients, pc.serving_info,
                    pc.allergens, pc.precautions, pc.source_url, pc.verified_at
             FROM product_compositions AS pc
             INNER JOIN products AS p ON p.id = pc.product_id' . $activeFilter
        )->fetchAll();
        foreach ($compositionRows as $composition) {
            $compositionsByProduct[$composition['product_id']] = product_composition_payload($composition);
        }
    } catch (PDOException $exception) {
        // Keep the public catalogue available until the composition migration is applied.
        error_log('[catalog] Product compositions are unavailable.');
    }

    $products = [];
    foreach ($rows as $row) {
        $products[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'category' => $row['category'],
            'badge' => $row['badge'],
            'price' => $row['price'] === null ? null : (float) $row['price'],
            'priceLabel' => $row['price_label'] ?? '',
            'bv' => $row['bv'] === null ? null : (float) $row['bv'],
            'quantity' => $row['quantity'] === null ? null : (int) $row['quantity'],
            'stock' => $row['stock'],
            'image' => catalog_public_url((string) ($row['image'] ?? ''), true),
            'sourceUrl' => catalog_public_url((string) ($row['source_url'] ?? '')),
            'short' => $row['short'] ?? '',
            'description' => $row['description'] ?? '',
            'active' => (bool) $row['active'],
            'sortOrder' => (int) $row['sort_order'],
            'prices' => $pricesByProduct[$row['id']] ?? [],
            'highlights' => $highlightsByProduct[$row['id']] ?? [],
            'composition' => $compositionsByProduct[$row['id']] ?? empty_product_composition(),
        ];
    }
    return $products;
}

function catalog_delivery_rates(PDO $pdo, bool $includeInactive = false): array
{
    return array_map('delivery_rate_payload', $pdo->query('SELECT * FROM delivery_rates'
        . ($includeInactive ? '' : ' WHERE active = 1') . ' ORDER BY commune')->fetchAll());
}

function save_delivery_rate(PDO $pdo, array $input): array
{
    try {
        $rate = delivery_normalize_rate($input);
    } catch (InvalidArgumentException $exception) {
        fail(400, $exception->getMessage());
    }
    $statement = $pdo->prepare('INSERT INTO delivery_rates (id, commune, amount, active, updated_at)
        VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE commune = VALUES(commune), amount = VALUES(amount),
        active = VALUES(active), updated_at = VALUES(updated_at)');
    $statement->execute([$rate['id'], $rate['commune'], $rate['amount'], $rate['active'] ? 1 : 0, now_iso()]);

    return $rate;
}

function catalog_payload(PDO $pdo, bool $includeInactive = false): array
{
    $categories = $pdo->query('SELECT id, label FROM categories ORDER BY label')->fetchAll();
    $markets = array_map(static fn(array $row): array => [
        'id' => $row['id'],
        'label' => $row['label'],
        'country' => $row['country'],
        'currency' => $row['currency'],
        'currencyLabel' => $row['currency_label'] ?: $row['currency'],
    ], $pdo->query('SELECT * FROM markets ORDER BY id')->fetchAll());

    $discountSql = 'SELECT * FROM discounts';
    if (!$includeInactive) {
        $discountSql .= ' WHERE active = 1';
    }
    $discountSql .= ' ORDER BY code';
    $discounts = array_map(static fn(array $row): array => [
        'code' => $row['code'],
        'type' => $row['type'],
        'value' => (float) $row['value'],
        'note' => $row['note'] ?? '',
        'active' => (bool) $row['active'],
        'rules' => promotion_decode_rules($row['rules'] ?? null),
    ], $pdo->query($discountSql)->fetchAll());

    return [
        'config' => get_settings($pdo),
        'categories' => $categories,
        'markets' => $markets,
        'products' => catalog_products($pdo, $includeInactive),
        'discounts' => $discounts,
        'promotionCountries' => promotion_countries(),
        'deliveryRates' => catalog_delivery_rates($pdo, $includeInactive),
        'serverTime' => gmdate('c'),
    ];
}
