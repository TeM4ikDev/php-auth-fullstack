<?php

declare(strict_types=1);

namespace App\Exceptions;

final class CategoryCycleException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('Category cannot be its own ancestor.');
    }
}
