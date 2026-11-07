<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('delivery_rates')) {
            Schema::create('delivery_rates', function (Blueprint $table): void {
                $table->string('id', 120)->primary();
                $table->string('commune', 120);
                $table->decimal('amount', 12, 2)->nullable();
                $table->decimal('distance_km', 8, 2)->nullable();
                $table->boolean('active')->default(true);
                $table->string('updated_at', 40);
            });
        }
        if (! Schema::hasColumn('orders', 'delivery_snapshot')) {
            Schema::table('orders', fn (Blueprint $table) => $table->json('delivery_snapshot')->nullable());
        }
        $seed = json_decode(file_get_contents(database_path('seeders/delivery-zones.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($seed['rates'] as $rate) {
            DB::table('delivery_rates')->insertOrIgnore(['id' => $rate['id'], 'commune' => $rate['commune'],
                'amount' => $rate['amount'], 'distance_km' => $rate['distanceKm'], 'active' => true,
                'updated_at' => now()->utc()->toIso8601String()]);
        }
    }

    public function down(): void
    {
        // Keep historical delivery snapshots and the administrator's rate choices.
    }
};
