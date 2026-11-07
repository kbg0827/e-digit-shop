<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CatalogService
{
    public function payload(bool $includeInactive = false): array
    {
        return [
            'config' => $this->settings(),
            'deliveryRates' => app(DeliveryService::class)->rates($includeInactive),
            'promotionCountries' => $this->promotionCountries(),
            'serverTime' => now()->utc()->toIso8601String(),
            'categories' => DB::table('categories')->orderBy('label')->get()->map(fn (object $row): array => ['id' => $row->id, 'label' => $row->label])->all(),
            'markets' => DB::table('markets')->orderBy('id')->get()->map(fn (object $row): array => [
                'id' => $row->id,
                'label' => $row->label,
                'country' => $row->country,
                'currency' => $row->currency,
                'currencyLabel' => $row->currency_label ?: $row->currency,
            ])->all(),
            'products' => $this->products($includeInactive),
            'discounts' => DB::table('discounts')->when(! $includeInactive, fn ($query) => $query->where('active', 1))
                ->orderBy('code')->get()->map(fn (object $row): array => [
                    'code' => $row->code,
                    'type' => $row->type,
                    'value' => (float) $row->value,
                    'note' => $row->note ?? '',
                    'active' => (bool) $row->active,
                    'rules' => promotion_decode_rules($row->rules ?? null),
                ])->all(),
        ];
    }

    private function promotionCountries(): array
    {
        app(PromotionService::class);

        return promotion_countries();
    }

    public function settings(): array
    {
        $settings = [];
        foreach (DB::table('settings')->get() as $row) {
            $decoded = json_decode((string) $row->value, true);
            $settings[$row->key] = json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
        }

        return $settings;
    }

    public function products(bool $includeInactive = false): array
    {
        $rows = DB::table('products')->when(! $includeInactive, fn ($query) => $query->where('active', 1))
            ->orderBy('sort_order')->orderBy('name')->get();
        if ($rows->isEmpty()) {
            return [];
        }
        $ids = $rows->pluck('id')->all();
        $rdcMarket = DB::table('markets')->where('id', 'rdc')->first();
        $prices = [];
        foreach (DB::table('product_prices')->whereIn('product_id', $ids)->get() as $price) {
            $prices[$price->product_id][$price->market_id] = (float) $price->amount;
        }
        $highlights = [];
        foreach (DB::table('product_highlights')->whereIn('product_id', $ids)->orderBy('position')->get() as $highlight) {
            $highlights[$highlight->product_id][] = $highlight->text;
        }

        return $rows->map(fn (object $row): array => [
            'id' => $row->id,
            'slug' => $row->slug ?: Str::slug((string) $row->name),
            'name' => $row->name,
            'category' => $row->category,
            'badge' => $row->badge,
            'price' => $row->price === null ? null : (float) $row->price,
            'priceLabel' => $row->price_label ?? '',
            'priceCurrency' => $rdcMarket?->currency ?? '',
            'priceCurrencyLabel' => $rdcMarket?->currency_label ?: ($rdcMarket?->currency ?? ''),
            'bv' => $row->bv === null ? null : (float) $row->bv,
            'quantity' => $row->quantity === null ? null : (int) $row->quantity,
            'lowStockThreshold' => (int) ($row->low_stock_threshold ?? 5),
            'stock' => $row->stock,
            'image' => $this->safeUrl((string) ($row->image ?? ''), true),
            'sourceUrl' => $this->safeUrl((string) ($row->source_url ?? '')),
            'short' => $row->short ?? '',
            'description' => $row->description ?? '',
            'active' => (bool) $row->active,
            'sortOrder' => (int) $row->sort_order,
            'prices' => $prices[$row->id] ?? [],
            'highlights' => $highlights[$row->id] ?? [],
        ])->all();
    }

    public function upsertProduct(array $input, int $sortOrder = 0, ?int $adminId = null): array
    {
        $name = ApiSupport::limited(ApiSupport::text($input, 'name', 'Produit E-Digit'), 255, 'Le nom');
        $id = Str::slug(ApiSupport::text($input, 'id', $name));
        if ($id === '') {
            ApiSupport::fail(400, 'Produit invalide.');
        }
        ApiSupport::limited($id, 180, 'L’identifiant');
        if ($name === '') {
            ApiSupport::fail(400, 'Le nom du produit est obligatoire.');
        }
        $category = ApiSupport::limited(ApiSupport::text($input, 'category', 'nutrition') ?: 'nutrition', 120, 'La catégorie');
        $badge = ApiSupport::limited(ApiSupport::text($input, 'badge'), 120, 'Le badge');
        $priceLabel = ApiSupport::limited(ApiSupport::text($input, 'priceLabel', ApiSupport::text($input, 'price_label')), 120, 'Le prix');
        $stock = ApiSupport::limited(ApiSupport::text($input, 'stock', 'À confirmer'), 120, 'Le stock');
        $image = ApiSupport::limited(ApiSupport::text($input, 'image'), 500, 'L’image');
        $sourceUrl = ApiSupport::limited(ApiSupport::text($input, 'sourceUrl', ApiSupport::text($input, 'source_url')), 500, 'Le lien source');
        $short = ApiSupport::limited(ApiSupport::text($input, 'short'), 2000, 'La description courte');
        $description = ApiSupport::limited(ApiSupport::text($input, 'description'), 20000, 'La description');
        if ($image !== '' && $this->safeUrl($image, true) === '') {
            ApiSupport::fail(400, 'URL image invalide : utilisez img/ ou HTTPS.');
        }
        if ($sourceUrl !== '' && $this->safeUrl($sourceUrl) === '') {
            ApiSupport::fail(400, 'Le lien source doit être une page du site ou une URL HTTPS sans identifiants.');
        }
        $quantity = ApiSupport::integer($input['quantity'] ?? null);
        if (isset($input['quantity']) && $input['quantity'] !== '' && ($quantity === null || is_bool($input['quantity']))) {
            ApiSupport::fail(400, 'Quantité invalide.');
        }
        if ($quantity !== null && ($quantity < 0 || $quantity > 100000000)) {
            ApiSupport::fail(400, 'Quantité invalide.');
        }
        $price = ApiSupport::numericField($input, 'price');
        $bv = ApiSupport::numericField($input, 'bv');
        foreach ([$price, $bv] as $number) {
            if ($number !== null && ($number < 0 || $number > 9999999999.99)) {
                ApiSupport::fail(400, 'Prix ou BV invalide.');
            }
        }
        $prices = $input['prices'] ?? $input['priceByMarket'] ?? [];
        if (! is_array($prices)) {
            ApiSupport::fail(400, 'Prix par marché invalides.');
        }
        $cleanPrices = [];
        foreach ($prices as $market => $amount) {
            if (($number = ApiSupport::numericField(['amount' => $amount], 'amount')) !== null) {
                if ($number < 0 || $number > 9999999999.99) {
                    ApiSupport::fail(400, 'Prix par marché invalide.');
                }
                $cleanPrices[(string) $market] = $number;
            }
        }
        if ($price !== null && ! array_key_exists('rdc', $cleanPrices)) {
            $cleanPrices['rdc'] = $price;
        }
        $highlights = $input['highlights'] ?? [];
        if (is_string($highlights)) {
            $highlights = preg_split('/\r?\n/', $highlights) ?: [];
        }
        if (! is_array($highlights) || count($highlights) > 50) {
            ApiSupport::fail(400, 'Les points clés doivent être une liste.');
        }
        $highlights = array_values(array_filter(array_map(function (mixed $value): string {
            if (! is_string($value)) {
                ApiSupport::fail(400, 'Chaque point clé doit être du texte.');
            }

            return ApiSupport::limited(trim($value), 1000, 'Point clé');
        }, $highlights)));
        $active = ApiSupport::booleanField($input, 'active');
        $orderInput = $input['sortOrder'] ?? $input['sort_order'] ?? $sortOrder;
        $order = ApiSupport::integer($orderInput);
        if ($order === null || is_bool($orderInput) || abs($order) > 2147483647) {
            ApiSupport::fail(400, 'Ordre de tri invalide.');
        }
        $timestamp = ApiSupport::isoNow();

        DB::table('categories')->updateOrInsert(['id' => $category], ['label' => ucfirst($category)]);
        $existing = DB::table('products')->where('id', $id)->lockForUpdate()->first();
        $slugBase = substr(Str::slug($name), 0, 150) ?: substr($id, 0, 150);
        $slug = trim((string) ($existing?->slug ?? ''));
        if ($slug === '') {
            $slug = $slugBase;
            $suffix = 2;
            while (DB::table('products')->where('slug', $slug)->where('id', '<>', $id)->exists()) {
                $slug = $slugBase.'-'.$suffix++;
            }
        }
        if ($existing && $existing->quantity !== null && $quantity === null) {
            ApiSupport::fail(409, 'Le suivi de stock ne peut pas être désactivé une fois activé.');
        }
        $threshold = $input['lowStockThreshold'] ?? ($existing->low_stock_threshold ?? 5);
        if (! is_int($threshold) || $threshold < 0 || $threshold > 100000000) {
            ApiSupport::fail(400, 'Seuil de stock invalide.');
        }
        $fields = [
            'name' => $name, 'slug' => $slug, 'category' => $category, 'badge' => $badge ?: null,
            'price' => $price, 'price_label' => $priceLabel, 'bv' => $bv,
            'quantity' => $quantity, 'stock' => $stock, 'image' => $image, 'source_url' => $sourceUrl,
            'short' => $short, 'description' => $description, 'active' => $active, 'sort_order' => $order,
            'low_stock_threshold' => $threshold,
            'updated_at' => $timestamp,
        ];
        DB::table('products')->updateOrInsert(['id' => $id], $existing ? $fields : $fields + ['created_at' => $timestamp]);
        DB::table('product_prices')->where('product_id', $id)->delete();
        foreach ($cleanPrices as $market => $amount) {
            if (! DB::table('markets')->where('id', $market)->exists()) {
                ApiSupport::fail(400, 'Marché invalide.');
            }
            DB::table('product_prices')->insert(['product_id' => $id, 'market_id' => $market, 'amount' => $amount]);
        }
        DB::table('product_highlights')->where('product_id', $id)->delete();
        foreach ($highlights as $position => $text) {
            DB::table('product_highlights')->insert(['product_id' => $id, 'position' => $position, 'text' => $text]);
        }
        $before = $existing?->quantity === null ? null : (int) $existing->quantity;
        if ($quantity !== null && $quantity !== $before) {
            app(InventoryService::class)->record($id, $quantity - ($before ?? 0), $before, $quantity,
                $existing ? 'catalog_adjustment' : 'initial_stock', null, 'Mise à jour du catalogue', $adminId);
        }

        return collect($this->products(true))->firstWhere('id', $id);
    }

    public function upsertDiscount(array $input): array
    {
        $code = ApiSupport::limited(ApiSupport::code(ApiSupport::text($input, 'code')), 100, 'Le code');
        $typeInput = ApiSupport::text($input, 'type');
        if (! in_array($typeInput, ['', 'fixed', 'percent', 'gift'], true)) {
            ApiSupport::fail(400, 'Type de remise invalide.');
        }
        $type = in_array($typeInput, ['fixed', 'gift'], true) ? $typeInput : 'percent';
        $rules = app(PromotionService::class)->rules($input['rules'] ?? []);
        if ($type === 'gift' && $rules['gift'] === '') {
            ApiSupport::fail(400, 'Le cadeau de la promotion est obligatoire.');
        }
        $value = max(0, ApiSupport::numericField($input, 'value') ?? 0);
        if ($code === '' || $value <= 0 || ($type === 'percent' && $value > 100)) {
            ApiSupport::fail(400, 'Code promotionnel invalide.');
        }
        $note = ApiSupport::limited(ApiSupport::text($input, 'note'), 500, 'La note');
        $active = ApiSupport::booleanField($input, 'active');
        $exists = DB::table('discounts')->where('code', $code)->exists();
        $timestamp = ApiSupport::isoNow();
        DB::table('discounts')->updateOrInsert(['code' => $code], [
            'type' => $type, 'value' => $value, 'note' => $note, 'active' => $active,
            'rules' => json_encode($rules, JSON_UNESCAPED_UNICODE),
            'updated_at' => $timestamp,
        ] + ($exists ? [] : ['created_at' => $timestamp]));

        return compact('code', 'type', 'value', 'note', 'active', 'rules');
    }

    public function import(array $input): void
    {
        $products = array_is_list($input) ? $input : ($input['products'] ?? []);
        $discounts = array_is_list($input) ? [] : ($input['discounts'] ?? []);
        if (! is_array($products) || ! array_is_list($products) || count($products) > 1000 || ! is_array($discounts) || ! array_is_list($discounts) || count($discounts) > 1000) {
            ApiSupport::fail(400, 'Catalogue invalide.');
        }
        foreach (array_merge($products, $discounts) as $entry) {
            if (! is_array($entry)) {
                ApiSupport::fail(400, 'Entrée de catalogue invalide.');
            }
        }
        DB::transaction(function () use ($products, $discounts): void {
            if (DB::table('orders')->exists()) {
                ApiSupport::fail(409, 'Import impossible : des commandes existent. Modifiez les produits individuellement pour préserver le stock et leur historique.');
            }
            DB::table('products')->delete();
            foreach ($products as $index => $product) {
                $this->upsertProduct($product, $index * 10);
            }
            DB::table('discounts')->delete();
            foreach ($discounts as $discount) {
                $this->upsertDiscount($discount);
            }
        });
    }

    public function reset(): void
    {
        $seed = $this->seedData();
        DB::transaction(function () use ($seed): void {
            if (DB::table('orders')->exists()) {
                ApiSupport::fail(409, 'Réinitialisation impossible : des commandes existent. Modifiez les produits individuellement pour préserver le stock et leur historique.');
            }
            DB::table('products')->delete();
            DB::table('categories')->delete();
            DB::table('markets')->delete();
            $this->seed($seed);
        });
    }

    public function deleteProduct(string $id): void
    {
        ApiSupport::limited($id, 180, 'Le produit');
        DB::transaction(function () use ($id): void {
            DB::table('products')->where('id', $id)->lockForUpdate()->first();
            $openOrder = DB::table('order_items as item')->join('orders as o', 'o.id', '=', 'item.order_id')
                ->where('item.product_id', $id)->whereNotIn('o.status', ['livree', 'annulee'])->exists();
            if ($openOrder) {
                ApiSupport::fail(409, 'Ce produit est lié à une commande en cours. Désactivez-le plutôt que de le supprimer.');
            }
            DB::table('products')->where('id', $id)->delete();
        });
    }

    private function seedData(): array
    {
        $seed = json_decode((string) file_get_contents(database_path('seeders/catalogue.json')), true);
        if (! is_array($seed)) {
            throw new \RuntimeException('Catalogue initial introuvable.');
        }

        return $seed;
    }

    private function seed(array $seed): void
    {
        foreach ($seed['config'] ?? [] as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => (string) $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
        foreach ($seed['categories'] ?? [] as $category) {
            DB::table('categories')->updateOrInsert(['id' => (string) $category['id']], ['label' => (string) $category['label']]);
        }
        foreach ($seed['markets'] ?? [] as $market) {
            DB::table('markets')->updateOrInsert(['id' => (string) $market['id']], [
                'label' => (string) $market['label'], 'country' => $market['country'] ?? null,
                'currency' => $market['currency'] ?? 'USD', 'currency_label' => $market['currencyLabel'] ?? $market['currency'] ?? 'USD',
            ]);
        }
        foreach ($seed['products'] ?? [] as $index => $product) {
            $this->upsertProduct($product, $index * 10);
        }
    }

    private function safeUrl(string $value, bool $allowImage = false): string
    {
        $value = trim($value);
        if ($value === '' || str_contains($value, '\\') || preg_match('/[\x00-\x20\x7f]/', $value)) {
            return '';
        }
        if (! $allowImage && preg_match('#^(?:\./)?(?:consultation|livres-ebooks|formations|consultations|shop|contact)\.php$#D', $value)) {
            return $value;
        }
        if ($allowImage && preg_match('#^(?:\./)?img/[a-zA-Z0-9_./%-]+\.(?:png|jpe?g|webp|gif|svg|ico)$#D', $value)) {
            $decoded = rawurldecode($value);

            return str_contains($decoded, '..') || str_contains($decoded, '\\') || preg_match('/[\x00-\x20\x7f]/', $decoded) ? '' : $value;
        }
        $parts = parse_url($value);
        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return '';
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : '';
    }
}
