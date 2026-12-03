<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Conversation extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'user_id', 'store_id', 'last_activity_at', 'expires_at'];

    protected $casts = [
        'user_id' => 'integer',
        'store_id' => 'integer',
        'last_activity_at' => 'immutable_datetime',
        'expires_at' => 'immutable_datetime',
    ];
}
