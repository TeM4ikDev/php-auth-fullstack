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
        Schema::create('store_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreignId('store_id')->nullable()->constrained('stores')->cascadeOnDelete();
            $table->string('role');
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement(
            'CREATE UNIQUE INDEX store_users_user_store_unique ON store_users (user_id, store_id) WHERE store_id IS NOT NULL',
        );
        DB::statement(
            'CREATE UNIQUE INDEX store_users_user_global_unique ON store_users (user_id) WHERE store_id IS NULL',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('store_users');
    }
};
