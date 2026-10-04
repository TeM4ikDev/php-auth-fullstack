<?php

declare(strict_types=1);

namespace App\Request;

use App\Request\Exception\ValidationException;

final class VerifyEmailRequest
{
    private function __construct(
        public readonly string $token,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $token = is_string($data['token'] ?? null) ? trim($data['token']) : '';

        if ($token === '') {
            throw new ValidationException('Verification token is required.');
        }

        return new self($token);
    }
}
