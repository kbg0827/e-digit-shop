<?php

declare(strict_types=1);

putenv('EDIGIT_ENV_FILE=' . __DIR__ . '/env.testing');
require_once __DIR__ . '/../php-api/catalog.php';

final class CountingCatalogDatabase extends PDO
{
    public int $queries = 0;

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->queries++;
        return parent::query($query);
    }
}

function check_catalog(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

$pdo = new CountingCatalogDatabase('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('CREATE TABLE products (
    id TEXT PRIMARY KEY, name TEXT, category TEXT, badge TEXT, price REAL,
    price_label TEXT, bv REAL, quantity INTEGER, stock TEXT, image TEXT,
    source_url TEXT, short TEXT, description TEXT, active INTEGER, sort_order INTEGER
)');
$pdo->exec('CREATE TABLE product_prices (product_id TEXT, market_id TEXT, amount REAL)');
$pdo->exec('CREATE TABLE product_highlights (product_id TEXT, position INTEGER, text TEXT)');
$pdo->exec('CREATE TABLE product_compositions (
    product_id TEXT PRIMARY KEY, official_ingredients TEXT, active_ingredients TEXT, serving_info TEXT,
    allergens TEXT, precautions TEXT, source_url TEXT, verified_at TEXT
)');
$pdo->exec("INSERT INTO product_compositions (product_id, official_ingredients) VALUES ('one', 'Composition de test')");

$pdo->exec("INSERT INTO products (id, name, category, price, active, sort_order)
    VALUES ('one', 'First', 'care', 10.5, 1, 0),
           ('two', 'Second', 'care', 20, 1, 1),
           ('hidden', 'Hidden', 'care', 30, 0, 2)");
$pdo->exec("INSERT INTO product_prices (product_id, market_id, amount)
    VALUES ('one', 'rdc', 10.5), ('one', 'other', 12),
           ('two', 'rdc', 20), ('hidden', 'rdc', 30)");
$pdo->exec("INSERT INTO product_highlights (product_id, position, text)
    VALUES ('one', 2, 'Second benefit'), ('one', 1, 'First benefit'),
           ('hidden', 1, 'Private benefit')");

$legacy = normalize_product(['id' => 'legacy', 'name' => 'Produit existant']);
check_catalog($legacy['id'] === 'legacy', 'Existing products without composition must remain readable.');
$public = catalog_products($pdo);
$expectedQueries = function_exists('product_composition_payload') ? 4 : 3;
check_catalog($pdo->queries === $expectedQueries, 'Public catalog must use one SELECT per dataset.');
if ($expectedQueries === 4) {
    check_catalog($public[0]['composition']['officialIngredients'] === 'Composition de test', 'Composition must belong to the correct product.');
    check_catalog($public[1]['composition']['officialIngredients'] === '', 'Missing composition must stay empty.');
}
check_catalog(array_column($public, 'id') === ['one', 'two'], 'Public catalog must exclude inactive products.');
check_catalog($public[0]['prices'] === ['rdc' => 10.5, 'other' => 12.0], 'Prices must retain their market mapping.');
check_catalog($public[0]['highlights'] === ['First benefit', 'Second benefit'], 'Highlights must retain position order.');
check_catalog($public[1]['highlights'] === [], 'Products without highlights must have an empty list.');

$pdo->queries = 0;
$all = catalog_products($pdo, true);
check_catalog($pdo->queries === $expectedQueries, 'Admin catalog must use the same query budget.');
check_catalog(array_column($all, 'id') === ['one', 'two', 'hidden'], 'Admin catalog must include inactive products.');
check_catalog($all[2]['prices'] === ['rdc' => 30.0], 'Admin catalog must include inactive prices.');

$insert = $pdo->prepare('INSERT INTO products (id, name, category, active, sort_order) VALUES (?, ?, ?, 1, ?)');
for ($index = 0; $index < 40; $index++) {
    $insert->execute(['extra-' . $index, 'Extra ' . $index, 'care', $index + 3]);
}
$pdo->queries = 0;
check_catalog(count(catalog_products($pdo)) === 42 && $pdo->queries === $expectedQueries, 'Query count must stay fixed as products grow.');

$pdo->exec('DELETE FROM product_highlights');
$pdo->exec('DELETE FROM product_prices');
$pdo->exec('DELETE FROM products');
$pdo->queries = 0;
check_catalog(catalog_products($pdo) === [] && $pdo->queries === 1, 'Empty catalog must skip child queries.');

echo "Catalog query and output checks passed.\n";
