<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BACKFILL = [
        ['placed', 'created_at', null],
        ['paid', 'updated_at', ['confirmed', 'shipped', 'completed']],
        ['shipped', 'updated_at', ['shipped', 'completed']],
        ['delivered', 'updated_at', ['completed']],
        ['cancelled', 'updated_at', ['cancelled']],
        ['payment_failed', 'updated_at', ['payment_failed']],
    ];

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_number', 64)->nullable();
        });

        Schema::create('order_history', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('stage');
            $table->string('note', 300)->nullable();
            $table->timestampTz('occurred_at', 6)->useCurrent();

            $table->index(['order_id', 'occurred_at']);
        });

        foreach (self::BACKFILL as [$stage, $column, $statuses]) {
            $orders = DB::table('orders')->select('id')->selectRaw('?', [$stage])->addSelect($column);

            if ($statuses !== null) {
                $orders->whereIn('status', $statuses);
            }

            DB::table('order_history')->insertUsing(['order_id', 'stage', 'occurred_at'], $orders);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_history');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('tracking_number');
        });
    }
};
