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
        Schema::create('product_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('price_minor');
            $table->timestampTz('recorded_at')->useCurrent();

            $table->index(['product_id', 'recorded_at']);
        });

        DB::table('product_price_histories')->insertUsing(
            ['product_id', 'price_minor', 'recorded_at'],
            DB::table('products')->select(['id', 'price_minor', 'created_at']),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('product_price_histories');
    }
};
