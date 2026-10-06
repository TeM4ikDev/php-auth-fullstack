<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Составной PK (ancestor_id, descendant_id) — Eloquent не умеет find()/save() на составных
 * ключах, поэтому эта модель используется только через query()->insert()/delete()/where()
 * в CategoryRepository, никогда как единичная сущность.
 */
final class CategoryClosure extends Model
{
    public $timestamps = false;

    protected $table = 'category_closure';

    protected $fillable = ['ancestor_id', 'descendant_id', 'depth'];
}
