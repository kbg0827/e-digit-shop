<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createIfMissing('settings', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->longText('value');
        });
        $this->createIfMissing('categories', function (Blueprint $table): void {
            $table->string('id', 120)->primary();
            $table->string('label');
        });
        $this->createIfMissing('markets', function (Blueprint $table): void {
            $table->string('id', 120)->primary();
            $table->string('label');
            $table->string('country')->nullable();
            $table->string('currency', 16)->default('USD');
            $table->string('currency_label', 32)->nullable();
        });
        $this->createIfMissing('products', function (Blueprint $table): void {
            $table->string('id', 180)->primary();
            $table->string('name');
            $table->string('category', 120);
            $table->string('badge', 120)->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('price_label', 120)->nullable();
            $table->decimal('bv', 12, 2)->nullable();
            $table->integer('quantity')->nullable();
            $table->string('stock', 120)->nullable();
            $table->string('image', 500)->nullable();
            $table->string('source_url', 500)->nullable();
            $table->text('short')->nullable();
            $table->longText('description')->nullable();
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->string('created_at', 40);
            $table->string('updated_at', 40);
            $table->foreign('category')->references('id')->on('categories');
        });
        $this->createIfMissing('product_prices', function (Blueprint $table): void {
            $table->string('product_id', 180);
            $table->string('market_id', 120);
            $table->decimal('amount', 12, 2);
            $table->primary(['product_id', 'market_id']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('market_id')->references('id')->on('markets')->cascadeOnDelete();
        });
        $this->createIfMissing('product_highlights', function (Blueprint $table): void {
            $table->string('product_id', 180);
            $table->integer('position');
            $table->text('text');
            $table->primary(['product_id', 'position']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
        $this->createIfMissing('discounts', function (Blueprint $table): void {
            $table->string('code', 100)->primary();
            $table->string('type', 20);
            $table->decimal('value', 12, 2);
            $table->string('note', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->string('created_at', 40);
            $table->string('updated_at', 40);
        });
        $this->createIfMissing('customers', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->string('first_name', 120)->nullable();
            $table->string('last_name', 120)->nullable();
            $table->string('email')->unique();
            $table->string('phone', 120)->nullable();
            $table->string('address1')->nullable();
            $table->string('address2')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('country', 120)->nullable();
            $table->string('password_hash');
            $table->string('created_at', 40);
            $table->string('updated_at', 40);
        });
        $this->createIfMissing('schema_migrations', function (Blueprint $table): void {
            $table->string('version', 190)->primary();
            $table->string('applied_at', 40);
        });
        $this->createIfMissing('sessions', function (Blueprint $table): void {
            $table->string('token_hash', 120)->primary();
            $table->string('role', 20);
            $table->bigInteger('customer_id')->nullable();
            $table->bigInteger('expires_at');
            $table->string('created_at', 40);
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
        });
        $this->createIfMissing('admin_users', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->string('full_name')->nullable();
            $table->string('email')->unique();
            $table->string('password_hash');
            $table->boolean('active')->default(true);
            $table->string('last_login_at', 40)->nullable();
            $table->string('created_at', 40);
            $table->string('updated_at', 40);
        });
        $this->createIfMissing('orders', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->string('order_number', 80)->nullable()->unique();
            $table->bigInteger('customer_id')->nullable();
            $table->string('first_name', 120);
            $table->string('last_name', 120)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 120);
            $table->string('address1');
            $table->string('address2')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('country', 120)->nullable();
            $table->string('market_id', 120);
            $table->string('discount_code', 100)->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total_bv', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->boolean('contains_quote')->default(false);
            $table->string('status', 40)->default('nouvelle');
            $table->text('notes')->nullable();
            $table->string('created_at', 40);
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
        });
        $this->createIfMissing('order_items', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->bigInteger('order_id');
            $table->string('product_id', 180)->nullable();
            $table->string('product_name');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->decimal('line_total', 12, 2)->nullable();
            $table->decimal('bv', 12, 2)->nullable();
            $table->decimal('line_bv', 12, 2)->nullable();
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
        });
        $this->createIfMissing('customer_activity', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->bigInteger('customer_id');
            $table->string('action', 120);
            $table->text('details')->nullable();
            $table->string('created_at', 40);
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
        });
        $this->createIfMissing('customer_favorites', function (Blueprint $table): void {
            $table->bigInteger('customer_id');
            $table->string('product_id', 180);
            $table->string('created_at', 40);
            $table->primary(['customer_id', 'product_id']);
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
        $this->createIfMissing('formation_inscriptions', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->string('full_name');
            $table->string('email')->nullable();
            $table->string('phone', 120);
            $table->string('training_type');
            $table->text('message')->nullable();
            $table->string('created_at', 40);
        });
        $this->createIfMissing('consultations_bzzworld', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->string('full_name');
            $table->string('email')->nullable();
            $table->string('phone', 120);
            $table->string('subject');
            $table->string('preferred_date', 120)->nullable();
            $table->string('preferred_format', 120)->nullable();
            $table->text('message')->nullable();
            $table->string('created_at', 40);
        });
        $this->createIfMissing('testimonials', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->string('customer_name', 120);
            $table->string('city', 120)->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('message');
            $table->boolean('approved')->default(false);
            $table->string('created_at', 40);
        });
        $this->createIfMissing('testimonial_publication_consents', function (Blueprint $table): void {
            $table->bigInteger('testimonial_id')->primary();
            $table->string('accepted_at', 40);
            $table->string('policy_version', 40);
            $table->foreign('testimonial_id')->references('id')->on('testimonials')->cascadeOnDelete();
        });
        $this->createIfMissing('notification_outbox', function (Blueprint $table): void {
            $table->bigInteger('id', true);
            $table->string('type', 80);
            $table->longText('payload');
            $table->string('status', 20)->default('pending');
            $table->integer('attempts')->default(0);
            $table->bigInteger('available_at');
            $table->string('created_at', 40);
            $table->string('processed_at', 40)->nullable();
            $table->text('last_error')->nullable();
            $table->index(['status', 'available_at'], 'idx_notification_outbox_pending');
        });
    }

    private function createIfMissing(string $name, Closure $definition): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Cette migration conserve les tables historiques. Restaurez une sauvegarde pour revenir en arrière.');
    }
};
