<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
