<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class OutboxEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['event_id', 'routing_key', 'payload', 'occurred_at', 'published_at', 'attempts', 'last_error'];

    protected $casts = ['payload' => 'array'];
}
