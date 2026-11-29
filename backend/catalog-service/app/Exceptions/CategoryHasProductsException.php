<?php

declare(strict_types=1);

namespace App\Exceptions;

final class CategoryHasProductsException extends EntityConflictException
{
    public function __construct()
    {
        parent::__construct('Category or its subcategories still have products.');
    }
}
