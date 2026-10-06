<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Auth\CatalogActor;
use App\Auth\TokenPayload;
use App\Enums\UserRole;
use App\Models\StoreUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * role=ADMIN в токене только открывает доступ к /admin — область видимости (какие именно сторы)
 * определяет store_users, не auth-service. Выполняется после AuthenticateJwt.
 */
final class RequireCatalogAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $payload = $request->attributes->get('tokenPayload');

        if (!$payload instanceof TokenPayload || $payload->role !== UserRole::Admin) {
            abort(403, 'Insufficient permissions.');
        }

        $rows = StoreUser::query()->where('user_id', $payload->userId)->get(['store_id']);

        if ($rows->isEmpty()) {
            abort(403, 'This account has no catalog admin access.');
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
