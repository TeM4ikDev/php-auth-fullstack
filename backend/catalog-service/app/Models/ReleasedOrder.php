<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ReleasedOrder extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'order_id';

    protected $keyType = 'string';

    protected $fillable = ['order_id', 'released_at'];
}
