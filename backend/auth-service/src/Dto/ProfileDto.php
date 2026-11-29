<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class ProfileDto
{
    public function __construct(
        public string $name,
        public ?string $phone,
        public string $email,
    ) {}
}
