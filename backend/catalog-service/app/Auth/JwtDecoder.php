<?php

declare(strict_types=1);

namespace App\Auth;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

/** Только проверяет токены auth-service — catalog-service их не выпускает. */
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
            abort(401, 'Invalid or expired token.');
        }
    }
}
