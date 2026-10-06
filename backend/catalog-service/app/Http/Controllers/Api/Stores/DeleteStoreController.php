<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Auth\CatalogActor;
use App\Repositories\Interfaces\StoreRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteStoreController
{
    public function __construct(private readonly StoreRepositoryInterface $stores)
    {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        /** @var CatalogActor $actor */
        $actor = $request->attributes->get('catalogActor');

        if (!$actor->isSuperadmin) {
            abort(403, 'Only a superadmin can delete stores.');
        }

        $this->stores->delete($id);

        return response()->json(null, 204);
    }
}
