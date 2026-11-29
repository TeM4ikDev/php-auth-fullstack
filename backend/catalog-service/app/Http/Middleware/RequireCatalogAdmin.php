<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Dto\Auth\TokenPayloadDto;
use App\Enums\UserRole;
use App\Exceptions\InsufficientPermissionsException;
use App\Services\Auth\ResolveCatalogActorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireCatalogAdmin
{
    public function __construct(private readonly ResolveCatalogActorService $actors) {}

    public function handle(Request $request, Closure $next): Response
    {
        $payload = $request->attributes->get('tokenPayload');

        if (! $payload instanceof TokenPayloadDto || $payload->role !== UserRole::Admin) {
            throw new InsufficientPermissionsException;
        }

        $request->attributes->set('catalogActor', $this->actors->execute($payload->userId));

        return $next($request);
    }
}
