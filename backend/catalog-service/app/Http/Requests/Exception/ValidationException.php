<?php

declare(strict_types=1);

namespace App\Http\Requests\Exception;

use App\Http\Exception\HttpException;

final class ValidationException extends HttpException
{
    public function __construct(string $message)
    {
        parent::__construct(422, $message);
    }
}
