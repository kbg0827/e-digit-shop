<?php

use App\Services\PromotionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('discounts', 'rules')) {
            Schema::table('discounts', fn (Blueprint $table) => $table->json('rules')->nullable());
        }
        if (! Schema::hasColumn('orders', 'promotion_snapshot')) {
            Schema::table('orders', fn (Blueprint $table) => $table->json('promotion_snapshot')->nullable());
        }
        app(PromotionService::class);
        foreach (promotion_seed_discounts() as $offer) {
            $offer['rules'] = json_encode($offer['rules'], JSON_UNESCAPED_UNICODE);
            $offer['created_at'] = $offer['updated_at'] = now()->utc()->toIso8601String();
            DB::table('discounts')->insertOrIgnore($offer);
        }
        foreach (['alpha-blossom' => 57, 'alphavmax' => 57, 'minoseed' => 57, 'angel-moon' => 59, 'alphameta' => 60, 'alphaspin-straw' => 199, 'ismart-s3-pillow' => 230, 'alphaspin' => 639, 'ismart-s3' => 1480] as $id => $amount) {
            if (DB::table('products')->where('id', $id)->exists() && DB::table('markets')->where('id', 'usa')->exists()) {
                DB::table('product_prices')->updateOrInsert(['product_id' => $id, 'market_id' => 'usa'], ['amount' => $amount]);
            }
        }
    }

    public function down(): void
    {
        // Preserve the order gift history and the reviewed country price sheet.
    }
};
