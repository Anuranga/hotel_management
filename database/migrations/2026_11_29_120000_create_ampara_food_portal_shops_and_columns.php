<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 140);
            $table->string('slug', 160)->unique();
            $table->string('owner_name', 120);
            $table->string('phone', 30);
            $table->string('address', 255)->default('Main Street, Ampara');
            $table->text('description')->nullable();
            $table->decimal('vat_rate', 5, 2)->default(18.00);
            $table->decimal('service_charge_rate', 5, 2)->default(10.00);
            $table->decimal('max_cashier_discount', 5, 2)->default(10.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('shop_id')
                ->nullable()
                ->after('id')
                ->constrained('shops')
                ->nullOnDelete();
        });

        Schema::table('restaurant_tables', function (Blueprint $table): void {
            $table->dropUnique('restaurant_tables_table_number_unique');
            $table->foreignId('shop_id')
                ->nullable()
                ->after('id')
                ->constrained('shops')
                ->cascadeOnDelete();
            $table->unique(['shop_id', 'table_number'], 'restaurant_tables_shop_table_unique');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropUnique('categories_slug_unique');
            $table->foreignId('shop_id')
                ->nullable()
                ->after('id')
                ->constrained('shops')
                ->cascadeOnDelete();
            $table->unique(['shop_id', 'slug'], 'categories_shop_slug_unique');
        });

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->foreignId('shop_id')
                ->nullable()
                ->after('id')
                ->constrained('shops')
                ->cascadeOnDelete();
            $table->decimal('discount_percentage', 5, 2)
                ->default(0.00)
                ->after('price');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('shop_id')
                ->nullable()
                ->after('id')
                ->constrained('shops')
                ->cascadeOnDelete();
            $table->string('order_type', 30)
                ->default('dine_in')
                ->after('restaurant_table_id');
            $table->string('delivery_notes', 255)
                ->nullable()
                ->after('customer_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('shop_id');
            $table->dropColumn(['order_type', 'delivery_notes']);
        });

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('shop_id');
            $table->dropColumn('discount_percentage');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropUnique('categories_shop_slug_unique');
            $table->dropConstrainedForeignId('shop_id');
            $table->unique('slug');
        });

        Schema::table('restaurant_tables', function (Blueprint $table): void {
            $table->dropUnique('restaurant_tables_shop_table_unique');
            $table->dropConstrainedForeignId('shop_id');
            $table->unique('table_number');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('shop_id');
        });

        Schema::dropIfExists('shops');
    }
};
