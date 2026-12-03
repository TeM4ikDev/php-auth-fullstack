<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE outbox_events ALTER COLUMN occurred_at TYPE timestamptz(6), ALTER COLUMN occurred_at SET DEFAULT clock_timestamp()');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE outbox_events ALTER COLUMN occurred_at TYPE timestamptz(0), ALTER COLUMN occurred_at SET DEFAULT CURRENT_TIMESTAMP');
    }
};
