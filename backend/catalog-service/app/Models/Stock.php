<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Stock extends Model
{
    const CREATED_AT = null;

    protected $table = 'stock';

    protected $fillable = ['product_id', 'store_id', 'quantity', 'reserved'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function available(): int
    {
        return $this->quantity - $this->reserved;
    }
}
