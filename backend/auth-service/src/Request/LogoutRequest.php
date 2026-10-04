<?php

declare(strict_types=1);

namespace App\Request;

final class LogoutRequest
{
    private function __construct(
        public readonly ?string $refreshToken,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $refreshToken = is_string($data['refreshToken'] ?? null) ? trim($data['refreshToken']) : '';

        return new self($refreshToken !== '' ? $refreshToken : null);
    }
}
