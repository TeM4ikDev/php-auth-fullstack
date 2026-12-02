<?php

declare(strict_types=1);

namespace App\Dto\Auth;

use App\Enums\TokenType;
use App\Enums\UserRole;
use UnexpectedValueException;

final readonly class TokenPayloadDto
{
    public function __construct(
        public int $userId,
        public string $email,
        public UserRole $role,
        public string $jti,
        public string $sessionId,
        public TokenType $type,
        public int $expiresAt,
    ) {}

    public static function fromClaims(JwtClaimsDto $claims): self
    {
        if (
            $claims->sub === null || $claims->email === null || $claims->role === null || $claims->jti === null
            || $claims->sid === null || $claims->typ === null || $claims->exp === null
        ) {
            throw new UnexpectedValueException('Token is missing required claims.');
        }

        $role = UserRole::tryFrom($claims->role);
        $type = TokenType::tryFrom($claims->typ);

        if ($role === null || $type === null) {
            throw new UnexpectedValueException('Token carries an unknown role or type claim.');
        }

        return new self($claims->sub, $claims->email, $role, $claims->jti, $claims->sid, $type, $claims->exp);
    }
}
