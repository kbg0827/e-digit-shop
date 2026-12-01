<?php

use App\Services\CatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('markets')->where('id', 'rdc')->exists()) {
            return;
        }

        $catalog = json_decode(file_get_contents(database_path('seeders/catalogue.json')), true, 512, JSON_THROW_ON_ERROR);
        $retailCategory = collect($catalog['categories'])->firstWhere('id', 'ventes-details');
        $retailProducts = collect($catalog['products'])->where('category', $retailCategory['id']);

        DB::transaction(function () use ($retailCategory, $retailProducts): void {
            $zenbru = DB::table('products')->where('id', 'zenbru');
            if ($zenbru->exists()) {
                $zenbru->update(['price' => 65, 'updated_at' => now()->utc()->toIso8601String()]);
                DB::table('product_prices')->upsert([
                    ['product_id' => 'zenbru', 'market_id' => 'rdc', 'amount' => 65],
                ], ['product_id', 'market_id'], ['amount']);
                DB::table('product_highlights')->where('product_id', 'zenbru')
                    ->whereIn('text', ['Prix RDC: 45 USD', 'Prix RDC : 45 USD'])->delete();
            }

            DB::table('categories')->insertOrIgnore($retailCategory);
            $service = app(CatalogService::class);
            foreach ($retailProducts as $product) {
                if (! DB::table('products')->where('id', $product['id'])->exists()) {
                    $service->upsertProduct($product);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep catalogue entries referenced by orders and preserve subsequent edits.
    }
};
