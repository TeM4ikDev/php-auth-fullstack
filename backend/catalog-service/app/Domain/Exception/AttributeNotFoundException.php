<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class AttributeNotFoundException extends HttpException
{
    public function __construct(string $message = 'Attribute not found.')
    {
        parent::__construct(404, $message);
    }
}
