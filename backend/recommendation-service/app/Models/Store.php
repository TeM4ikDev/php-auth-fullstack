<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Store extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'store_id';

    protected $fillable = ['store_id', 'status', 'version'];

    protected function casts(): array
    {
        return ['store_id' => 'integer', 'version' => 'integer'];
    }
}
