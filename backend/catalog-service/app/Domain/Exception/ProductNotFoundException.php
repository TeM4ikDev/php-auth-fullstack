<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class ProductNotFoundException extends HttpException
{
    public function __construct(string $message = 'Product not found.')
    {
        parent::__construct(404, $message);
    }
}
