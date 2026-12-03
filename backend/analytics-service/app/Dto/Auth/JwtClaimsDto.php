<?php

declare(strict_types=1);

namespace App\Dto\Auth;

final readonly class JwtClaimsDto
{
    public function __construct(
        public ?int $sub,
        public ?string $email,
        public ?string $role,
        public ?string $jti,
        public ?string $sid,
        public ?string $typ,
        public ?int $exp,
    ) {}

    public static function fromDecoded(object $decoded): self
    {
        $claims = get_object_vars($decoded);

        return new self(
            sub: isset($claims['sub']) ? (int) $claims['sub'] : null,
            email: isset($claims['email']) ? (string) $claims['email'] : null,
            role: isset($claims['role']) ? (string) $claims['role'] : null,
            jti: isset($claims['jti']) ? (string) $claims['jti'] : null,
            sid: isset($claims['sid']) ? (string) $claims['sid'] : null,
            typ: isset($claims['typ']) ? (string) $claims['typ'] : null,
            exp: isset($claims['exp']) ? (int) $claims['exp'] : null,
        );
    }
}
