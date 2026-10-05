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
            // user_id — это sub из JWT auth-service; FK невозможен, БД другого сервиса.
            $table->unsignedBigInteger('user_id');
            // NULL = SUPERADMIN (видит все сторы), конкретный store_id = STORE_ADMIN своего стора.
            $table->foreignId('store_id')->nullable()->constrained('stores')->cascadeOnDelete();
            $table->string('role');
            $table->timestampTz('created_at')->useCurrent();
        });

        // Postgres не считает NULL равным NULL в обычном UNIQUE — нужны частичные индексы,
        // чтобы у пользователя была ровно одна глобальная строка (store_id IS NULL) и не более
        // одной строки на конкретный store_id.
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
