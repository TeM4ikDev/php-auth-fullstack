<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE stock ADD CONSTRAINT stock_covers_reserved CHECK (reserved >= 0 AND quantity >= reserved)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE stock DROP CONSTRAINT stock_covers_reserved');
    }
};
