<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ProductPriceHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'price_minor', 'recorded_at'];

    protected $casts = ['recorded_at' => 'datetime'];
}
