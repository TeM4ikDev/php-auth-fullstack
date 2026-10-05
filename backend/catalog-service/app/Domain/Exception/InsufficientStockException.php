<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class InsufficientStockException extends HttpException
{
    public function __construct(string $message = 'Insufficient stock.')
    {
        parent::__construct(409, $message);
    }
}
