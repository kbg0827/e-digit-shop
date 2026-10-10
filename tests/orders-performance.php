<?php

declare(strict_types=1);

putenv('EDIGIT_ENV_FILE=' . __DIR__ . '/env.testing');
require_once __DIR__ . '/../php-api/orders.php';

final class CountingOrdersDatabase extends PDO
{
    public int $queries = 0;

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->queries++;
        return parent::prepare($query, $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->queries++;
        return parent::query($query);
    }
}

function check_orders(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

$pdo = new CountingOrdersDatabase('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('CREATE TABLE orders (
    id INTEGER PRIMARY KEY, order_number TEXT, customer_id INTEGER,
    first_name TEXT, last_name TEXT, email TEXT, phone TEXT,
    address1 TEXT, address2 TEXT, city TEXT, country TEXT,
    market_id TEXT, discount_code TEXT, discount_amount REAL,
    subtotal REAL, total_bv REAL, total REAL, contains_quote INTEGER,
    status TEXT, notes TEXT, created_at TEXT
)');
$pdo->exec('CREATE TABLE order_items (
    id INTEGER PRIMARY KEY, order_id INTEGER, product_id TEXT,
    product_name TEXT, quantity INTEGER, unit_price REAL,
    line_total REAL, bv REAL, line_bv REAL
)');
$pdo->exec("INSERT INTO orders (
    id, order_number, customer_id, first_name, last_name, email, phone,
    address1, address2, city, country, market_id, discount_code,
    discount_amount, subtotal, total_bv, total, contains_quote,
    status, notes, created_at
) VALUES
    (1, 'A', 7, 'Anne', 'A', 'a@example.test', '1', 'Rue A', NULL, 'Kinshasa', 'CD', 'rdc', NULL, 0, 30, 3, 30, 0, 'nouvelle', '', '2026-09-01'),
    (2, 'B', 8, 'Bob', 'B', 'b@example.test', '2', 'Rue B', NULL, 'Kinshasa', 'CD', 'rdc', NULL, 0, 20, 2, 20, 0, 'nouvelle', '', '2026-09-02'),
    (3, 'C', 7, 'Anne', 'A', 'a@example.test', '1', 'Rue A', NULL, 'Kinshasa', 'CD', 'rdc', NULL, 0, 10, 1, 10, 0, 'nouvelle', '', '2026-09-03')");
$pdo->exec("INSERT INTO order_items (
    id, order_id, product_id, product_name, quantity, unit_price,
    line_total, bv, line_bv
) VALUES
    (3, 1, 'p3', 'Third', 1, 10, 10, 1, 1),
    (1, 1, 'p1', 'First', 1, 10, 10, 1, 1),
    (2, 1, 'p2', 'Second', 1, 10, 10, 1, 1),
    (4, 2, 'secret', 'Other customer', 1, 20, 20, 2, 2)");

$pdo->queries = 0;
$customer = customer_orders($pdo, 7);
check_orders($pdo->queries === 2, 'Customer order list should use two queries.');
check_orders(array_column($customer, 'number') === ['C', 'A'], 'Customer orders must remain newest first.');
check_orders($customer[0]['items'] === [], 'Orders without items must retain an empty array.');
check_orders(array_column($customer[1]['items'], 'productId') === ['p1', 'p2', 'p3'], 'Items must remain ordered by id.');
check_orders($customer[1]['items'][0]['unitPrice'] === 10.0, 'Item prices must remain numeric.');
check_orders(!isset($customer[0]['customerId']), 'Customer payload must not expose admin fields.');

$pdo->queries = 0;
$admin = admin_orders($pdo, 2);
check_orders($pdo->queries === 2, 'Admin order list should use two queries.');
check_orders(array_column($admin, 'number') === ['C', 'B'], 'Admin limit and order must be preserved.');
check_orders($admin[1]['items'][0]['productId'] === 'secret', 'Admin list must attach each item to its order.');
check_orders($admin[1]['customer']['firstName'] === 'Bob', 'Admin customer fields must be preserved.');

$pdo->queries = 0;
check_orders(customer_orders($pdo, 999) === [] && $pdo->queries === 1, 'Empty lists must skip the item query.');

$insert = $pdo->prepare("INSERT INTO orders (
    id, order_number, customer_id, first_name, phone, address1,
    market_id, discount_amount, subtotal, total_bv, total,
    contains_quote, status, created_at
) VALUES (?, ?, 9, 'Many', '9', 'Rue C', 'rdc', 0, 0, 0, 0, 0, 'nouvelle', '2026-09-04')");
for ($index = 100; $index < 601; $index++) {
    $insert->execute([$index, 'M' . $index]);
}
$pdo->queries = 0;
check_orders(count(customer_orders($pdo, 9)) === 501 && $pdo->queries === 3, 'Large lists must batch item queries.');

echo "Order query and payload checks passed.\n";
