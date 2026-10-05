<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('attributes')->cascadeOnDelete();
            // Ровно одна из трёх колонок заполнена — какая зависит от attributes.type;
            // проверяется в AttributeValueValidator, не на уровне БД.
            $table->string('value_string')->nullable();
            $table->decimal('value_number', 20, 6)->nullable();
            $table->boolean('value_bool')->nullable();
            $table->foreignId('option_id')->nullable()->constrained('attribute_options')->cascadeOnDelete();

            $table->unique(['product_id', 'attribute_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_attribute_values');
    }
};
