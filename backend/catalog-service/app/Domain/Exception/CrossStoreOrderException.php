<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class CrossStoreOrderException extends HttpException
{
    public function __construct(string $message = 'An order cannot span products from different stores.')
    {
        parent::__construct(422, $message);
    }
}
