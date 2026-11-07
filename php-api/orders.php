<?php

declare(strict_types=1);

require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/accounts.php';

function order_payload(PDO $pdo, array $row, ?array $preloadedItems = null): array
{
    if ($preloadedItems === null) {
        $statement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
        $statement->execute([$row['id']]);
        $preloadedItems = $statement->fetchAll();
    }
    $items = array_map(static fn(array $item): array => [
        'productId' => $item['product_id'],
        'name' => $item['product_name'],
        'quantity' => (int) $item['quantity'],
        'unitPrice' => $item['unit_price'] === null ? null : (float) $item['unit_price'],
        'lineTotal' => $item['line_total'] === null ? null : (float) $item['line_total'],
        'bv' => $item['bv'] === null ? null : (float) $item['bv'],
        'lineBv' => $item['line_bv'] === null ? null : (float) $item['line_bv'],
    ], $preloadedItems);

    return [
        'id' => (int) $row['id'],
        'number' => $row['order_number'],
        'status' => $row['status'],
        'market' => $row['market_id'],
        'subtotal' => (float) $row['subtotal'],
        'discountCode' => $row['discount_code'],
        'discountAmount' => (float) $row['discount_amount'],
        'promotions' => json_decode($row['promotion_snapshot'] ?? '{}', true) ?: [],
        'delivery' => json_decode($row['delivery_snapshot'] ?? '{}', true) ?: [],
        'totalBv' => (float) $row['total_bv'],
        'total' => (float) $row['total'],
        'containsQuote' => (bool) $row['contains_quote'],
        'createdAt' => $row['created_at'],
        'items' => $items,
    ];
}

function order_items_for_rows(PDO $pdo, array $rows): array
{
    $itemsByOrder = [];
    // Bound placeholder counts for customers with a large order history.
    foreach (array_chunk(array_column($rows, 'id'), 500) as $orderIds) {
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $statement = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ({$placeholders}) ORDER BY order_id, id");
        $statement->execute($orderIds);
        foreach ($statement->fetchAll() as $item) {
            $itemsByOrder[(int) $item['order_id']][] = $item;
        }
    }
    return $itemsByOrder;
}

function customer_orders(PDO $pdo, int $customerId): array
{
    $statement = $pdo->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC');
    $statement->execute([$customerId]);
    $rows = $statement->fetchAll();
    $itemsByOrder = order_items_for_rows($pdo, $rows);
    return array_map(
        static fn(array $row): array => order_payload($pdo, $row, $itemsByOrder[(int) $row['id']] ?? []),
        $rows
    );
}

function order_status_options(): array
{
    return [
        'nouvelle' => 'Nouvelle',
        'confirmee' => 'Confirmée',
        'en_preparation' => 'En préparation',
        'en_livraison' => 'En livraison',
        'livree' => 'Livrée',
        'annulee' => 'Annulée',
    ];
}

function admin_order_payload(PDO $pdo, array $row, ?array $preloadedItems = null): array
{
    $payload = order_payload($pdo, $row, $preloadedItems);
    $payload['customerId'] = $row['customer_id'] === null ? null : (int) $row['customer_id'];
    $payload['customer'] = [
        'firstName' => $row['first_name'] ?? '',
        'lastName' => $row['last_name'] ?? '',
        'email' => $row['email'] ?? '',
        'phone' => $row['phone'] ?? '',
        'address1' => $row['address1'] ?? '',
        'address2' => $row['address2'] ?? '',
        'city' => $row['city'] ?? '',
        'country' => $row['country'] ?? '',
    ];
    $payload['notes'] = $row['notes'] ?? '';
    return $payload;
}

function admin_orders(PDO $pdo, int $limit = 250): array
{
    $limit = max(1, min($limit, 500));
    $statement = $pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT {$limit}");
    $rows = $statement->fetchAll();
    $itemsByOrder = order_items_for_rows($pdo, $rows);
    return array_map(
        static fn(array $row): array => admin_order_payload($pdo, $row, $itemsByOrder[(int) $row['id']] ?? []),
        $rows
    );
}

function admin_update_order_status(PDO $pdo, int $orderId, array $data): array
{
    if ($orderId <= 0) {
        fail(400, 'Identifiant de commande invalide.');
    }

    $status = trim(input_text($data, 'status'));
    $statusOptions = order_status_options();
    if (!array_key_exists($status, $statusOptions)) {
        fail(400, 'Statut de commande invalide.');
    }

    $existing = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $existing->execute([$orderId]);
    $order = $existing->fetch();
    if (!$order) {
        fail(404, 'Commande introuvable.');
    }

    $statement = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $statement->execute([$status, $orderId]);

    if (!empty($order['customer_id']) && $status !== (string) $order['status']) {
        log_customer_activity(
            $pdo,
            (int) $order['customer_id'],
            'order_status',
            sprintf('Commande %s : %s', $order['order_number'], $statusOptions[$status])
        );
    }

    $refresh = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $refresh->execute([$orderId]);
    return admin_order_payload($pdo, $refresh->fetch());
}

function product_price_for_market(array $product, string $marketId): ?float
{
    if (isset($product['prices'][$marketId])) {
        return optional_float($product['prices'][$marketId]);
    }
    return $marketId === 'rdc' ? optional_float($product['price'] ?? null) : null;
}

function create_order(PDO $pdo, array $data): array
{
    enforce_rate_limit('orders', app_config()['rate_limit_order_max']);
    require_legal_acceptance($data);
    $cartItems = $data['items'] ?? [];
    if (!is_array($cartItems) || !array_is_list($cartItems) || $cartItems === [] || count($cartItems) > 50) {
        fail(400, 'Le panier est vide.');
    }

    $customerData = is_array($data['customer'] ?? null) ? $data['customer'] : [];
    validate_text_inputs($customerData, ['firstName', 'lastName', 'email', 'phone', 'address1', 'address2', 'city', 'country', 'notes']);
    validate_text_inputs($data, ['notes', 'market', 'discountCode']);
    $notes = trim(input_text($data, 'notes', input_text($customerData, 'notes')));
    require_text_length($notes, 2000, 'Les notes');
    $customer = current_customer($pdo);
    $field = static fn(string $key, string $column = ''): string => trim((string) (
        $customerData[$key] ?? ($customer[$column ?: $key] ?? '')
    ));

    $firstName = $field('firstName', 'first_name');
    $lastName = $field('lastName', 'last_name');
    $email = normalize_email($customerData['email'] ?? ($customer['email'] ?? ''));
    $phone = normalize_phone($customerData['phone'] ?? ($customer['phone'] ?? ''));
    $address1 = $field('address1');
    $address2 = $field('address2');
    $city = $field('city');
    $country = $field('country');

    validate_contact_email($email);
    validate_contact_phone($phone, true);
    validate_customer_fields(compact('firstName', 'lastName', 'address1', 'address2', 'city', 'country'), true);
    if (!empty($data['honeypot']) || !empty($data['website'])) fail(400, 'Demande invalide.');

    if ($firstName === '' || $phone === '' || $address1 === '') {
        fail(400, 'Nom, téléphone et adresse sont obligatoires.');
    }
    if (!preg_match('/^\+?[0-9\s().-]{6,24}$/', $phone)) {
        fail(400, 'Téléphone invalide.');
    }

    $settings = get_settings($pdo);
    $marketId = trim((string) ($data['market'] ?? $settings['defaultMarket'] ?? 'rdc'));
    $market = $pdo->prepare('SELECT 1 FROM markets WHERE id = ?');
    $market->execute([$marketId]);
    if (!$market->fetchColumn()) {
        $marketId = 'rdc';
    }

    $products = [];
    foreach (catalog_products($pdo) as $product) {
        $products[$product['id']] = $product;
    }
    if (count($cartItems) > 50) {
        fail(400, 'Le panier contient trop de lignes.');
    }

    $normalized = [];
    $subtotal = 0.0;
    $totalBv = 0.0;
    $containsQuote = false;
    foreach ($cartItems as $item) {
        if (!is_array($item)) fail(400, 'Ligne de panier invalide.');
        $productId = input_text($item, 'id');
        require_text_length($productId, 180, 'Le produit');
        $quantity = $item['quantity'] ?? null;
        if (!is_int($quantity) || $quantity < 1 || $quantity > 99) {
            fail(400, 'Quantité invalide.');
        }
        $product = $products[$productId] ?? null;
        if (!$product || $quantity <= 0) {
            fail(400, 'Produit de panier invalide.');
        }
        if ($product['quantity'] !== null && $product['quantity'] < $quantity) {
            fail(409, 'Stock insuffisant pour ' . $product['name'] . '.');
        }
        $unitPrice = product_price_for_market($product, $marketId);
        $lineTotal = $unitPrice === null ? null : $unitPrice * $quantity;
        $bv = optional_float($product['bv'] ?? null);
        $lineBv = $bv === null ? null : $bv * $quantity;
        if ($lineTotal === null) {
            $containsQuote = true;
        } else {
            $subtotal += $lineTotal;
        }
        if ($lineBv !== null) {
            $totalBv += $lineBv;
        }
        $normalized[] = compact('product', 'quantity', 'unitPrice', 'lineTotal', 'bv', 'lineBv');
    }
    if ($normalized === []) {
        fail(400, 'Aucun produit valide dans le panier.');
    }

    require_text_length($firstName, 120, 'Le nom');
    require_text_length($lastName, 120, 'Le post-nom');
    require_text_length($address1, 255, 'L’adresse');
    require_text_length((string) ($data['notes'] ?? ''), 2000, 'La note');

    $promotionCountry = strtoupper(trim(input_text($data, 'promotionCountry')));
    $promotionContext = ['country' => $promotionCountry, 'market' => $marketId,
        'bv' => $totalBv, 'containsQuote' => $containsQuote];
    $offers = $pdo->query('SELECT * FROM discounts WHERE active = 1 ORDER BY code')->fetchAll();
    $pricing = promotion_pricing($offers, $promotionContext, $subtotal, normalize_code($data['discountCode'] ?? ''));
    $discountCode = $pricing['code'] ?: ($pricing['gifts'][0]['code'] ?? '');
    $discountAmount = $pricing['amount'];
    $promotionSnapshot = json_encode(['gifts' => $pricing['gifts'], 'country' => $promotionCountry], JSON_UNESCAPED_UNICODE);
    try {
        $delivery = delivery_quote(catalog_delivery_rates($pdo), $data, $marketId);
    } catch (InvalidArgumentException $exception) {
        fail(400, $exception->getMessage());
    }
    if ($delivery['included']) {
        if ($city !== '' && mb_strtolower(trim($city)) !== 'kinshasa') {
            fail(400, 'Le tarif par commune concerne uniquement une livraison à Kinshasa.');
        }
        $city = 'Kinshasa';
    }
    $deliveryFee = $delivery['fee'];
    $deliverySnapshot = json_encode($delivery, JSON_UNESCAPED_UNICODE);
    $total = max($subtotal - $discountAmount + $deliveryFee, 0);

    return transaction($pdo, static function () use (
        $pdo, $data, $notes, $customer, $firstName, $lastName, $email, $phone,
        $address1, $address2, $city, $country, $marketId, $discountCode,
        $discountAmount, $subtotal, $totalBv, $total, $containsQuote, $normalized, $promotionSnapshot, $deliverySnapshot
    ): array {
        if ($customer) {
            $update = $pdo->prepare(
                'UPDATE customers SET first_name = ?, last_name = ?, phone = ?,
                 address1 = ?, address2 = ?, city = ?, country = ?, updated_at = ?
                 WHERE id = ?'
            );
            $update->execute([
                $firstName, $lastName, $phone, $address1, $address2, $city,
                $country, now_iso(), $customer['id'],
            ]);
        }

        $statement = $pdo->prepare(
            'INSERT INTO orders (
                customer_id, first_name, last_name, email, phone, address1,
                address2, city, country, market_id, discount_code,
                discount_amount, subtotal, total_bv, total, contains_quote,
                status, notes, created_at, promotion_snapshot, delivery_snapshot
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $customer['id'] ?? null, $firstName, $lastName, $email, $phone,
            $address1, $address2, $city, $country, $marketId,
            $discountCode ?: null, $discountAmount, $subtotal, $totalBv, $total,
            $containsQuote ? 1 : 0, 'nouvelle',
            $notes,
            now_iso(), $promotionSnapshot, $deliverySnapshot,
        ]);
        $orderId = (int) $pdo->lastInsertId();
        $orderNumber = 'ED' . gmdate('Ymd') . '-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE orders SET order_number = ? WHERE id = ?')
            ->execute([$orderNumber, $orderId]);

        $itemStatement = $pdo->prepare(
            'INSERT INTO order_items (
                order_id, product_id, product_name, quantity, unit_price,
                line_total, bv, line_bv
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stockStatement = $pdo->prepare(
            'UPDATE products SET quantity = quantity - ?, updated_at = ?
             WHERE id = ? AND quantity >= ?'
        );
        foreach ($normalized as $item) {
            $product = $item['product'];
            $itemStatement->execute([
                $orderId, $product['id'], $product['name'], $item['quantity'],
                $item['unitPrice'], $item['lineTotal'], $item['bv'], $item['lineBv'],
            ]);
            if ($product['quantity'] !== null) {
                $stockStatement->execute([
                    $item['quantity'], now_iso(), $product['id'], $item['quantity'],
                ]);
                if ($stockStatement->rowCount() !== 1) {
                    fail(409, 'Stock insuffisant pour ' . $product['name'] . '.');
                }
            }
        }

        if ($customer) {
            log_customer_activity(
                $pdo,
                (int) $customer['id'],
                'order_created',
                sprintf('Commande %s créée, montant %.2f', $orderNumber, $total)
            );
        }
        $refresh = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $refresh->execute([$orderId]);
        $payload = order_payload($pdo, $refresh->fetch());
        $payload['customer'] = [
            'firstName' => $firstName,
            'lastName' => $lastName,
            'email' => $email,
            'phone' => $phone,
        ];
        enqueue_admin_notification($pdo, 'order', $payload);
        unset($payload['customer']);
        return $payload;
    });
}
