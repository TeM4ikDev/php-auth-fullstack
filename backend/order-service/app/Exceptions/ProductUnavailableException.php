<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ProductUnavailableException extends BusinessRuleException
{
    public function __construct(int $productId)
    {
        parent::__construct("Product {$productId} is not available.");
    }
}
