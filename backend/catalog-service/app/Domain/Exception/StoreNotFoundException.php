<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class StoreNotFoundException extends HttpException
{
    public function __construct(string $message = 'Store not found.')
    {
        parent::__construct(404, $message);
    }
}
