<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Category extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'category_id';

    protected $fillable = ['category_id', 'store_id', 'parent_id', 'name', 'deleted', 'version'];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'store_id' => 'integer',
            'parent_id' => 'integer',
            'deleted' => 'boolean',
            'version' => 'integer',
        ];
    }
}
