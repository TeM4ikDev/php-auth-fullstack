<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ParentCategoryNotFoundException extends EntityNotFoundException
{
    public function __construct()
    {
        parent::__construct('Parent category not found.');
    }
}
