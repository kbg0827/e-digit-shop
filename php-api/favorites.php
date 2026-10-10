<?php

declare(strict_types=1);

require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/accounts.php';

function customer_favorite_ids(PDO $pdo, int $customerId): array
{
    $statement = $pdo->prepare(
        'SELECT product_id FROM customer_favorites WHERE customer_id = ? ORDER BY created_at DESC'
    );
    $statement->execute([$customerId]);
    return array_values(array_map('strval', array_column($statement->fetchAll(), 'product_id')));
}

function customer_favorites(PDO $pdo, int $customerId): array
{
    $favoriteIds = customer_favorite_ids($pdo, $customerId);
    if ($favoriteIds === []) {
        return [];
    }

    $productsById = [];
    foreach (catalog_products($pdo) as $product) {
        $productsById[$product['id']] = $product;
    }

    $favorites = [];
    foreach ($favoriteIds as $productId) {
        if (isset($productsById[$productId])) {
            $favorites[] = $productsById[$productId];
        }
    }

    return $favorites;
}

function add_customer_favorite(PDO $pdo, int $customerId, string $productId): array
{
    $productId = trim($productId);
    require_text_length($productId, 180, 'Le produit');
    if ($productId === '') {
        fail(400, 'Produit invalide.');
    }

    $product = $pdo->prepare('SELECT id, name FROM products WHERE id = ? AND active = 1');
    $product->execute([$productId]);
    $row = $product->fetch();
    if (!$row) {
        fail(404, 'Produit introuvable.');
    }

    $statement = $pdo->prepare(
        'INSERT IGNORE INTO customer_favorites (customer_id, product_id, created_at) VALUES (?, ?, ?)'
    );
    $statement->execute([$customerId, $productId, now_iso()]);

    if ($statement->rowCount() > 0) {
        log_customer_activity($pdo, $customerId, 'favorite_added', 'Favori ajoute : ' . $row['name']);
    }

    return [
        'favoriteIds' => customer_favorite_ids($pdo, $customerId),
        'favorites' => customer_favorites($pdo, $customerId),
    ];
}

function remove_customer_favorite(PDO $pdo, int $customerId, string $productId): array
{
    $productId = trim($productId);
    require_text_length($productId, 180, 'Le produit');
    if ($productId === '') {
        fail(400, 'Produit invalide.');
    }

    $statement = $pdo->prepare(
        'DELETE FROM customer_favorites WHERE customer_id = ? AND product_id = ?'
    );
    $statement->execute([$customerId, $productId]);

    if ($statement->rowCount() > 0) {
        log_customer_activity($pdo, $customerId, 'favorite_removed', 'Favori retire : ' . $productId);
    }

    return [
        'favoriteIds' => customer_favorite_ids($pdo, $customerId),
        'favorites' => customer_favorites($pdo, $customerId),
    ];
}
