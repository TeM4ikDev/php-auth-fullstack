<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_snapshots', function (Blueprint $table) {
            $table->unsignedBigInteger('store_id')->primary();
            $table->string('status');
            $table->timestampTz('source_occurred_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_snapshots');
    }
};
