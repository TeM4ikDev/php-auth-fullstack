<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Auth\CatalogActor;
use App\Auth\TokenPayload;
use App\Enums\UserRole;
use App\Exceptions\InsufficientPermissionsException;
use App\Exceptions\NoCatalogAccessException;
use App\Models\StoreUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireCatalogAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $payload = $request->attributes->get('tokenPayload');

        if (!$payload instanceof TokenPayload || $payload->role !== UserRole::Admin) {
            throw new InsufficientPermissionsException;
        }

        $rows = StoreUser::query()->where('user_id', $payload->userId)->get(['store_id']);

        if ($rows->isEmpty()) {
            throw new NoCatalogAccessException;
        }

        $isSuperadmin = false;
        $storeIds = [];

        foreach ($rows as $row) {
            if ($row->store_id === null) {
                $isSuperadmin = true;
            } else {
                $storeIds[] = (int) $row->store_id;
            }
        }

        $request->attributes->set('catalogActor', new CatalogActor($payload->userId, $isSuperadmin, $storeIds));

        return $next($request);
    }
}
