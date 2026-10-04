<?php

declare(strict_types=1);

namespace App\Request;

use App\Http\Request;
use App\Request\Exception\ValidationException;

final class UserIdRequest
{
    private function __construct(
        public readonly int $id,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $id = $request->routeParam('id');

        if ($id === null || !ctype_digit($id)) {
            throw new ValidationException('Invalid user id.');
        }

        return new self((int) $id);
    }
}
