<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class DuplicateKeyException extends HttpException
{
    public function __construct(string $message)
    {
        parent::__construct(409, $message);
    }
}
