<?php

declare(strict_types=1);

namespace App\Request;

use App\Http\Request;
use App\Request\Exception\ValidationException;

final class NotificationIdRequest
{
    private function __construct(
        public readonly string $id,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $id = $request->routeParam('id');

        if ($id === null || $id === '') {
            throw new ValidationException('Invalid notification id.');
        }

        return new self($id);
    }
}
