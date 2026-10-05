<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class ProductImageNotFoundException extends HttpException
{
    public function __construct(string $message = 'Product image not found.')
    {
        parent::__construct(404, $message);
    }
}
