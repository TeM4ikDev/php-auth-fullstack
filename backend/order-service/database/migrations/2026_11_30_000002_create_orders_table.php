<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('user_email');
            $table->unsignedBigInteger('store_id');
            $table->string('status');
            $table->unsignedBigInteger('total_minor');
            $table->string('currency', 3);
            $table->string('idempotency_key', 100);
            $table->string('payment_intent_id')->nullable()->unique();
            $table->string('client_secret')->nullable();
            $table->timestampTz('payment_expires_at')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->timestampsTz();

            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'payment_expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
