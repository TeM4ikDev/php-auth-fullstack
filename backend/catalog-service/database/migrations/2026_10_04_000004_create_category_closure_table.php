<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Closure table: строка (ancestor=X, descendant=X, depth=0) есть для каждой категории —
        // это даёт «все товары поддерева X» одним JOIN/IN по descendant_id без рекурсивных CTE.
        Schema::create('category_closure', function (Blueprint $table) {
            $table->foreignId('ancestor_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('descendant_id')->constrained('categories')->cascadeOnDelete();
            $table->integer('depth');

            $table->primary(['ancestor_id', 'descendant_id']);
            $table->index('descendant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_closure');
    }
};
