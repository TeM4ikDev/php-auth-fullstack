<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('sku');
            $table->string('slug');
            $table->string('name');
            $table->text('description')->nullable();
            // Минорные единицы (копейки) — чтобы float не протекал через репозиторий.
            $table->integer('price_minor');
            $table->char('currency', 3);
            $table->string('status')->default('draft');
            $table->timestampsTz();
            $table->timestampTz('deleted_at')->nullable();
        });

        // Уникальность sku/slug должна действовать только среди неудалённых товаров —
        // обычный UNIQUE(store_id, sku) заблокировал бы повторное использование артикула
        // после soft delete.
        DB::statement(
            'CREATE UNIQUE INDEX products_store_sku_unique ON products (store_id, sku) WHERE deleted_at IS NULL',
        );
        DB::statement(
            'CREATE UNIQUE INDEX products_store_slug_unique ON products (store_id, slug) WHERE deleted_at IS NULL',
        );
        DB::statement('CREATE INDEX products_category_id_idx ON products (category_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
