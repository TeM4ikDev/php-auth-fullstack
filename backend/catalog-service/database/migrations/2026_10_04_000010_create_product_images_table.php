<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            // Ключ объекта в S3-совместимом хранилище (products/{productId}/{uuid}.{ext}).
            $table->string('object_key');
            $table->string('original_name');
            $table->string('mime');
            $table->unsignedInteger('size_bytes');
            $table->integer('position')->default(0);
            $table->timestampTz('created_at')->useCurrent();

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
