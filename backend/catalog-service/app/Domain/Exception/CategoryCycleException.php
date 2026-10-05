<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Http\Exception\HttpException;

final class CategoryCycleException extends HttpException
{
    public function __construct(string $message = 'A category cannot become a descendant of itself.')
    {
        parent::__construct(409, $message);
    }
}
