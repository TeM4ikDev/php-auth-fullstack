<?php

declare(strict_types=1);

namespace App\Dto\Auth;

use App\Enums\UserRole;

final readonly class ActorDto
{
    public function __construct(
        public int $userId,
        public string $email,
        public UserRole $role,
    ) {}

    public static function fromToken(TokenPayloadDto $payload): self
    {
        return new self($payload->userId, $payload->email, $payload->role);
    }
}
