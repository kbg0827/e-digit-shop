<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('low_stock_threshold')->default(5);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('carrier', 120)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->string('stock_released_at', 40)->nullable();
        });

        Schema::create('order_status_history', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('order_id');
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('note', 500)->nullable();
            $table->string('carrier', 120)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->bigInteger('changed_by_admin_id')->nullable();
            $table->string('created_at', 40);
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->foreign('changed_by_admin_id')->references('id')->on('admin_users')->nullOnDelete();
            $table->index(['order_id', 'id']);
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->string('product_id', 180);
            $table->bigInteger('order_id')->nullable();
            $table->integer('change');
            $table->integer('quantity_before')->nullable();
            $table->integer('quantity_after')->nullable();
            $table->string('reason', 60);
            $table->string('note', 500)->nullable();
            $table->bigInteger('admin_user_id')->nullable();
            $table->string('created_at', 40);
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
            $table->foreign('admin_user_id')->references('id')->on('admin_users')->nullOnDelete();
            $table->index(['product_id', 'id']);
            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('order_status_history');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['carrier', 'tracking_number', 'stock_released_at']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('low_stock_threshold');
        });
    }
};
