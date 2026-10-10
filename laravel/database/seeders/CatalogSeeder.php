<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = $this->catalog();
        $timestamp = now()->utc()->toIso8601String();

        DB::transaction(function () use ($catalog, $timestamp): void {
            if (DB::table('settings')->where('key', 'catalog_initialized_at')->exists()) {
                return;
            }

            $existingCatalog = DB::table('products')->exists()
                || DB::table('categories')->exists()
                || DB::table('markets')->exists()
                || DB::table('settings')->exists();

            $initialized = DB::table('settings')->insertOrIgnore([
                'key' => 'catalog_initialized_at',
                'value' => json_encode($timestamp, JSON_THROW_ON_ERROR),
            ]);

            if ($initialized !== 1 || $existingCatalog) {
                return;
            }

            foreach ($catalog['config'] as $key => $value) {
                DB::table('settings')->insertOrIgnore([
                    'key' => $key,
                    'value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ]);
            }

            foreach ($catalog['categories'] as $category) {
                DB::table('categories')->insertOrIgnore([
                    'id' => $category['id'],
                    'label' => $category['label'],
                ]);
            }

            foreach ($catalog['markets'] as $market) {
                DB::table('markets')->insertOrIgnore([
                    'id' => $market['id'],
                    'label' => $market['label'],
                    'country' => $market['country'] ?? null,
                    'currency' => $market['currency'] ?? 'USD',
                    'currency_label' => $market['currencyLabel'] ?? $market['currency'] ?? 'USD',
                ]);
            }

            $usedSlugs = [];
            foreach ($catalog['products'] as $index => $product) {
                $productId = $product['id'];
                $categoryId = $product['category'];
                $baseSlug = substr(Str::slug((string) $product['name']), 0, 150) ?: substr((string) $productId, 0, 150);
                $slug = $baseSlug;
                $slugSuffix = 2;
                while (isset($usedSlugs[$slug])) {
                    $slug = $baseSlug.'-'.$slugSuffix++;
                }
                $usedSlugs[$slug] = true;

                DB::table('categories')->insertOrIgnore([
                    'id' => $categoryId,
                    'label' => ucfirst($categoryId),
                ]);

                $created = DB::table('products')->insertOrIgnore([
                    'id' => $productId,
                    'slug' => $slug,
                    'name' => $product['name'],
                    'category' => $categoryId,
                    'badge' => $product['badge'] ?? null,
                    'price' => $product['price'] ?? null,
                    'price_label' => $product['priceLabel'] ?? '',
                    'bv' => $product['bv'] ?? null,
                    'quantity' => $product['quantity'] ?? null,
                    'stock' => $product['stock'] ?? 'À confirmer',
                    'image' => $product['image'] ?? '',
                    'source_url' => $product['sourceUrl'] ?? '',
                    'short' => $product['short'] ?? '',
                    'description' => $product['description'] ?? '',
                    'active' => $product['active'] ?? true,
                    'sort_order' => $product['sortOrder'] ?? $index * 10,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);

                if ($created !== 1) {
                    continue;
                }

                foreach ($product['prices'] ?? [] as $marketId => $amount) {
                    DB::table('product_prices')->insertOrIgnore([
                        'product_id' => $productId,
                        'market_id' => $marketId,
                        'amount' => $amount,
                    ]);
                }

                foreach ($product['highlights'] ?? [] as $position => $highlight) {
                    DB::table('product_highlights')->insertOrIgnore([
                        'product_id' => $productId,
                        'position' => $position,
                        'text' => $highlight,
                    ]);
                }
            }
        });
    }

    /**
     * @return array{config: array<string, mixed>, categories: list<array<string, mixed>>, markets: list<array<string, mixed>>, products: list<array<string, mixed>>}
     *
     * @throws JsonException
     */
    private function catalog(): array
    {
        $source = file_get_contents(database_path('seeders/catalogue.json'));

        if ($source === false) {
            throw new RuntimeException('Catalogue initial introuvable.');
        }

        $catalog = json_decode($source, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($catalog)) {
            throw new RuntimeException('Catalogue initial invalide.');
        }

        return $catalog;
    }
}
