<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\UpdateStore;
use App\Domain\Auth\CatalogActor;
use App\Http\Exception\ForbiddenException;
use App\Http\Requests\Admin\UpdateStoreRequest;
use App\Http\Resources\StoreResource;
use Illuminate\Http\JsonResponse;

final class UpdateStoreController
{
    public function __construct(private readonly UpdateStore $updateStore)
    {
    }

    public function __invoke(UpdateStoreRequest $request, int $id): JsonResponse
    {
        /** @var CatalogActor $actor */
        $actor = $request->attributes->get('catalogActor');

        if (!$actor->canAccessStore($id)) {
            throw new ForbiddenException();
        }

        $store = $this->updateStore->handle($id, $request->validated('name'), $request->validated('status'));

        return response()->json(['data' => StoreResource::fromDto($store)]);
    }
}
