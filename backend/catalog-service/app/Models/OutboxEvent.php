<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class OutboxEvent extends Model
{
    public $timestamps = false;

    protected $table = 'outbox_events';

    protected $fillable = ['event_id', 'routing_key', 'payload', 'occurred_at', 'published_at', 'attempts', 'last_error'];

    protected $casts = ['payload' => 'array'];

    /** @param array<string, mixed> $payload */
    public static function record(string $routingKey, array $payload): void
    {
        self::create([
            'event_id' => (string) Str::uuid(),
            'routing_key' => $routingKey,
            'payload' => $payload,
        ]);
    }
}
