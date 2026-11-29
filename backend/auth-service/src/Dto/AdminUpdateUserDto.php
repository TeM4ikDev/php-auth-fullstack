<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\UserRole;

final readonly class AdminUpdateUserDto
{
    public function __construct(
        public string $name,
        public ?string $phone,
        public string $email,
        public UserRole $role,
        public bool $banned,
    ) {}
}
