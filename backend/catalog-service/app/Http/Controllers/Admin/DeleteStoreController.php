<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\DeleteStore;
use App\Domain\Auth\CatalogActor;
use App\Http\Exception\ForbiddenException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteStoreController
{
    public function __construct(private readonly DeleteStore $deleteStore)
    {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        /** @var CatalogActor $actor */
        $actor = $request->attributes->get('catalogActor');

        if (!$actor->isSuperadmin) {
            throw new ForbiddenException('Only a superadmin can delete stores.');
        }

        $this->deleteStore->handle($id);

        return response()->json(null, 204);
    }
}
