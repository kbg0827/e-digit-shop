<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('slug', 160)->nullable();
        });

        $used = [];
        foreach (DB::table('products')->orderBy('id')->get(['id', 'name']) as $product) {
            $base = substr(Str::slug((string) $product->name), 0, 150);
            if ($base === '') {
                $base = substr(Str::slug((string) $product->id), 0, 150);
            }
            if ($base === '') {
                $base = 'produit';
            }
            $slug = $base;
            $suffix = 2;
            while (isset($used[$slug])) {
                $slug = $base.'-'.$suffix++;
            }
            DB::table('products')->where('id', $product->id)->update(['slug' => $slug]);
            $used[$slug] = true;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
