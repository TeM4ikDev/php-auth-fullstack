<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Dto\Auth\TokenPayloadDto;
use App\Enums\UserRole;
use App\Exceptions\ReportAccessForbiddenException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireReportAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $payload = $request->attributes->get('tokenPayload');

        if (! $payload instanceof TokenPayloadDto || ! in_array($payload->role, [UserRole::Analyst, UserRole::Admin], true)) {
            throw new ReportAccessForbiddenException;
        }

        return $next($request);
    }
}
