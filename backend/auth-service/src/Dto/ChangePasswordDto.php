<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class ChangePasswordDto
{
    public function __construct(
        public string $currentPassword,
        public string $newPassword,
    ) {}
}
