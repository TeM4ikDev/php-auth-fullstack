<?php

declare(strict_types=1);

namespace App\Dto;

final class AccessTokenDto
{
    public function __construct(
        public readonly string $jti,
        public readonly int $expiresAt,
    ) {
    }
}
