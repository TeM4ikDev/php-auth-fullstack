<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            // string|number|bool|enum — проверяется в AttributeValueValidator (App\Domain\Attribute),
            // не на уровне БД, как и role в users.sql auth-service.
            $table->string('type');
            $table->timestampsTz();

            $table->unique(['store_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attributes');
    }
};
