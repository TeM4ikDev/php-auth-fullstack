<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class CategoryNotFoundException extends HttpException
{
    public function __construct(string $message = 'Category not found.')
    {
        parent::__construct(404, $message);
    }
}
