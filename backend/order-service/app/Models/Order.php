<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Order extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'user_email', 'store_id', 'status', 'total_minor', 'currency', 'idempotency_key',
        'payment_intent_id', 'client_secret', 'payment_expires_at', 'failure_reason', 'tracking_number',
        'refund_status', 'refunded_at',
    ];

    protected $casts = ['payment_expires_at' => 'datetime'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderHistory::class)->orderBy('occurred_at')->orderBy('id');
    }
}
