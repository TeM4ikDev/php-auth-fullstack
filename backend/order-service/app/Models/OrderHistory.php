<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class OrderHistory extends Model
{
    public $timestamps = false;

    protected $table = 'order_history';

    protected $fillable = ['order_id', 'stage', 'note', 'occurred_at'];

    protected $casts = ['occurred_at' => 'immutable_datetime'];
}
