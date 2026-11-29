<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ProductImageNotFoundException extends EntityNotFoundException
{
    public function __construct()
    {
        parent::__construct('Product image not found.');
    }
}
