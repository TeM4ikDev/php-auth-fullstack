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
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

        Schema::create('product_documents', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->primary();
            $table->unsignedBigInteger('store_id')->index();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('name')->default('');
            $table->string('slug')->default('');
            $table->text('description')->default('');
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->string('currency', 3)->default('');
            $table->string('status');
            $table->jsonb('attributes_list')->default('[]');
            $table->string('image')->nullable();
            $table->integer('available')->default(0);
            $table->bigInteger('product_version')->default(0);
            $table->bigInteger('stock_version')->default(0);
            $table->text('content')->default('');
            $table->bigInteger('revision')->default(0);
            $table->boolean('pending')->default(false)->index();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE product_documents ADD COLUMN embedding vector(384)');

        Schema::create('categories', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->primary();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name');
            $table->boolean('deleted')->default(false);
            $table->bigInteger('version');
        });

        Schema::create('stores', function (Blueprint $table) {
            $table->unsignedBigInteger('store_id')->primary();
            $table->string('status');
            $table->bigInteger('version');
        });

        Schema::create('processed_events', function (Blueprint $table) {
            $table->uuid('event_id')->primary();
            $table->string('routing_key');
            $table->timestampTz('processed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_events');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('product_documents');
    }
};
