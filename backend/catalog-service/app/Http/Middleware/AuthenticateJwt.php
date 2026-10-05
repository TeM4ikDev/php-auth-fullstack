<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Auth\TokenBlacklistInterface;
use App\Domain\Auth\TokenType;
use App\Http\Exception\UnauthenticatedException;
use App\Infrastructure\Auth\Exception\InvalidTokenException;
use App\Infrastructure\Auth\Exception\TokenRevokedException;
use App\Infrastructure\Auth\JwtDecoder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateJwt
{
    public function __construct(
        private readonly JwtDecoder $decoder,
        private readonly TokenBlacklistInterface $blacklist,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            throw new UnauthenticatedException();
        }

        $payload = $this->decoder->decode($token);

        if ($payload->type !== TokenType::Access) {
            throw new InvalidTokenException();
        }

        if ($this->blacklist->isRevoked($payload->jti)) {
            throw new TokenRevokedException();
        }

        $request->attributes->set('tokenPayload', $payload);

        return $next($request);
    }
}
