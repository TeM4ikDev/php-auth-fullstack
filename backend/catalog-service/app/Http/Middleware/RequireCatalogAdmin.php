<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Auth\CatalogActor;
use App\Domain\Auth\TokenPayload;
use App\Domain\Auth\UserRole;
use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Http\Exception\ForbiddenException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * role=ADMIN в токене только открывает доступ к /admin — область видимости (какие именно сторы)
 * определяет store_users, не auth-service. Выполняется после AuthenticateJwt.
 */
final class RequireCatalogAdmin
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $payload = $request->attributes->get('tokenPayload');

        if (!$payload instanceof TokenPayload || $payload->role !== UserRole::Admin) {
            throw new ForbiddenException();
        }

        $rows = $this->repository->findBy(Entity::StoreUser, [['user_id', '=', $payload->userId]]);

        if ($rows === []) {
            throw new ForbiddenException('This account has no catalog admin access.');
        }

        $isSuperadmin = false;
        $storeIds = [];

        foreach ($rows as $row) {
            if ($row['store_id'] === null) {
                $isSuperadmin = true;
            } else {
                $storeIds[] = (int) $row['store_id'];
            }
        }

        $request->attributes->set('catalogActor', new CatalogActor($payload->userId, $isSuperadmin, $storeIds));

        return $next($request);
    }
}
