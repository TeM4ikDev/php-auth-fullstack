<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\TokenType;
use App\Exceptions\InvalidTokenException;
use App\Exceptions\MissingTokenException;
use App\Exceptions\RevokedTokenException;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use App\Services\Auth\JwtDecoder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateJwt
{
    public function __construct(
        private readonly JwtDecoder $decoder,
        private readonly TokenBlacklistRepositoryInterface $blacklist,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            throw new MissingTokenException;
        }

        $payload = $this->decoder->decode($token);

        if ($payload->type !== TokenType::Access) {
            throw new InvalidTokenException;
        }

        if ($this->blacklist->isRevoked($payload->jti)) {
            throw new RevokedTokenException;
        }

        $request->attributes->set('tokenPayload', $payload);

        return $next($request);
    }
}
