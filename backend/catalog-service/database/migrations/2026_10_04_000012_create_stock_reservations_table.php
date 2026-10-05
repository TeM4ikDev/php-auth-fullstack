<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            // Внешний id заказа из будущего Order Service — не FK, другой сервис.
            $table->string('order_id');
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->integer('quantity');
            // reserved|released|expired
            $table->string('status')->default('reserved');
            $table->timestampTz('expires_at')->nullable();
            $table->timestampsTz();

            // Вторая, независимая от processed_events защита от повторного резерва одной позиции.
            $table->unique(['order_id', 'product_id']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
    }
};
