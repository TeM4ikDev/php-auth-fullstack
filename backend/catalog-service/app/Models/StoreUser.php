<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class StoreUser extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'store_id', 'role'];
}
