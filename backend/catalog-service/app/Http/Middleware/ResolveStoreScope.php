<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Auth\CatalogActor;
use App\Http\Exception\ForbiddenException;
use App\Http\Requests\Exception\ValidationException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * storeId приходит явно (query для GET, тело для POST/PATCH) — суперадмину разрешено любое
 * значение, store-админу только из своего списка. Повторная проверка store_id происходит и в
 * самих сервисах (критерии выборки/записи) — изоляция тенанта не должна зависеть от того,
 * повесили ли этот middleware на роут.
 */
final class ResolveStoreScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->attributes->get('catalogActor');

        if (!$actor instanceof CatalogActor) {
            throw new ForbiddenException();
        }

        $storeId = $request->query('storeId') ?? $request->input('storeId');

        if ($storeId === null || !is_numeric($storeId)) {
            throw new ValidationException('storeId is required.');
        }

        $storeId = (int) $storeId;

        if (!$actor->canAccessStore($storeId)) {
            throw new ForbiddenException('You do not have access to this store.');
        }

        $request->attributes->set('storeId', $storeId);

        return $next($request);
    }
}
