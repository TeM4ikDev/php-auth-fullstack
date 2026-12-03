<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Dto\Auth\TokenPayloadDto;
use App\Enums\UserRole;
use App\Exceptions\AdminOnlyException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $payload = $request->attributes->get('tokenPayload');

        if (! $payload instanceof TokenPayloadDto || $payload->role !== UserRole::Admin) {
            throw new AdminOnlyException;
        }

        return $next($request);
    }
}
