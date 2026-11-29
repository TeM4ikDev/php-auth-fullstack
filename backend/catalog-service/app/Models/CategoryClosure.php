<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class CategoryClosure extends Model
{
    public $timestamps = false;

    protected $table = 'category_closure';

    protected $fillable = ['ancestor_id', 'descendant_id', 'depth'];
}
