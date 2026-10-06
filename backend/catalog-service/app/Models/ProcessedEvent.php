<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ProcessedEvent extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'processed_events';

    protected $primaryKey = 'event_id';

    protected $keyType = 'string';

    protected $fillable = ['event_id', 'routing_key', 'processed_at'];

    /** Вставляет отметку «обработано», если eventId ещё не встречался. */
    public static function markProcessedIfNew(string $eventId, string $routingKey): bool
    {
        $inserted = self::query()->insertOrIgnore([
            'event_id' => $eventId,
            'routing_key' => $routingKey,
            'processed_at' => now(),
        ]);

        return $inserted > 0;
    }
}
