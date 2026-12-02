<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('released_orders', function (Blueprint $table) {
            $table->string('order_id')->primary();
            $table->timestampTz('released_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('released_orders');
    }
};
