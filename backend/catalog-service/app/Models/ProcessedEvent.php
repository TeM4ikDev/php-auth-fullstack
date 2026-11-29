<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ProcessedEvent extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'event_id';

    protected $keyType = 'string';

    protected $fillable = ['event_id', 'routing_key', 'processed_at'];
}
