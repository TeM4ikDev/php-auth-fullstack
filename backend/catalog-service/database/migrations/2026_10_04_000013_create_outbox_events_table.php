<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('routing_key');
            $table->jsonb('payload');
            $table->timestampTz('occurred_at')->useCurrent();
            // NULL = ещё не отправлено — catalog:outbox-relay выбирает именно такие строки.
            $table->timestampTz('published_at')->nullable();
            $table->integer('attempts')->default(0);
            $table->text('last_error')->nullable();

            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
    }
};
