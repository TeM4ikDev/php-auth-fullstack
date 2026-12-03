<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ProductDocument extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'product_id';

    protected $fillable = [
        'product_id', 'store_id', 'category_id', 'name', 'slug', 'description', 'price_minor', 'currency', 'status',
        'attributes_list', 'image', 'available', 'product_version', 'stock_version', 'content', 'revision', 'pending',
        'embedding',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'store_id' => 'integer',
            'category_id' => 'integer',
            'price_minor' => 'integer',
            'available' => 'integer',
            'product_version' => 'integer',
            'stock_version' => 'integer',
            'revision' => 'integer',
            'pending' => 'boolean',
            'attributes_list' => 'array',
        ];
    }
}
