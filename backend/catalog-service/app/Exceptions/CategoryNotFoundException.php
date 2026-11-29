<?php

declare(strict_types=1);

namespace App\Exceptions;

final class CategoryNotFoundException extends EntityNotFoundException
{
    public function __construct()
    {
        parent::__construct('Category not found.');
    }
}
