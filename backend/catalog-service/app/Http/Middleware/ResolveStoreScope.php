<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Dto\Auth\CatalogActorDto;
use App\Exceptions\InsufficientPermissionsException;
use App\Exceptions\StoreAccessDeniedException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class ResolveStoreScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->attributes->get('catalogActor');

        if (! $actor instanceof CatalogActorDto) {
            throw new InsufficientPermissionsException;
        }

        $storeId = $request->query('storeId') ?? $request->input('storeId');

        if ($storeId === null || ! is_numeric($storeId)) {
            throw ValidationException::withMessages(['storeId' => 'storeId is required.']);
        }

        $storeId = (int) $storeId;

        if (! $actor->canAccessStore($storeId)) {
            throw new StoreAccessDeniedException;
        }

        $request->attributes->set('storeId', $storeId);

        return $next($request);
    }
}
