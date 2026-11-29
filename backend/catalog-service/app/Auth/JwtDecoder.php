<?php

declare(strict_types=1);

namespace App\Auth;

use App\Exceptions\InvalidTokenException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

final class JwtDecoder
{
    public function __construct(
        private readonly string $secret,
        private readonly string $algorithm,
    ) {
    }

    public function decode(string $token): TokenPayload
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, $this->algorithm));

            return TokenPayload::fromClaims((array) $decoded);
        } catch (Throwable) {
            throw new InvalidTokenException;
        }
    }
}
