<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Auth\JwtDecoder;
use App\Enums\TokenType;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateJwt
{
    public function __construct(
        private readonly JwtDecoder $decoder,
        private readonly TokenBlacklistRepositoryInterface $blacklist,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            abort(401, 'Authentication required.');
        }

        $payload = $this->decoder->decode($token);

        if ($payload->type !== TokenType::Access) {
            abort(401, 'Invalid or expired token.');
        }

        if ($this->blacklist->isRevoked($payload->jti)) {
            abort(401, 'This token has been revoked.');
        }

        $request->attributes->set('tokenPayload', $payload);

        return $next($request);
    }
}
