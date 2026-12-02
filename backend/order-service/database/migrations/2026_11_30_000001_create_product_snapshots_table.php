<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_snapshots', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->primary();
            $table->unsignedBigInteger('store_id');
            $table->string('name');
            $table->unsignedBigInteger('price_minor');
            $table->string('currency', 3);
            $table->string('status');
            $table->timestampTz('source_occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_snapshots');
    }
};
