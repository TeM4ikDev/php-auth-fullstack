<?php

declare(strict_types=1);

namespace App\Request;

use App\Request\Exception\ValidationException;

final class RefreshTokenRequest
{
    private function __construct(
        public readonly string $refreshToken,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $refreshToken = is_string($data['refreshToken'] ?? null) ? trim($data['refreshToken']) : '';

        if ($refreshToken === '') {
            throw new ValidationException('Refresh token is required.');
        }

        return new self($refreshToken);
    }
}
