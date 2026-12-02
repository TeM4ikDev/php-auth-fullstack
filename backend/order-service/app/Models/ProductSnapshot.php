<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ProductSnapshot extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'product_id';

    protected $fillable = ['product_id', 'store_id', 'name', 'price_minor', 'currency', 'status', 'source_occurred_at'];

    protected $casts = ['source_occurred_at' => 'datetime'];
}
