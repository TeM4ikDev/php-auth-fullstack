<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Dto\Auth\JwtClaimsDto;
use App\Dto\Auth\TokenPayloadDto;
use App\Exceptions\InvalidTokenException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

final class JwtDecoder
{
    public function __construct(
        private readonly string $secret,
        private readonly string $algorithm,
    ) {}

    public function decode(string $token): TokenPayloadDto
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, $this->algorithm));

            return TokenPayloadDto::fromClaims(JwtClaimsDto::fromDecoded($decoded));
        } catch (Throwable) {
            throw new InvalidTokenException;
        }
    }
}
