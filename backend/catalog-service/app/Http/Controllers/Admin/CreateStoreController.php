<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\CreateStore;
use App\Domain\Auth\CatalogActor;
use App\Http\Exception\ForbiddenException;
use App\Http\Requests\Admin\CreateStoreRequest;
use App\Http\Resources\StoreResource;
use Illuminate\Http\JsonResponse;

final class CreateStoreController
{
    public function __construct(private readonly CreateStore $createStore)
    {
    }

    public function __invoke(CreateStoreRequest $request): JsonResponse
    {
        /** @var CatalogActor $actor */
        $actor = $request->attributes->get('catalogActor');

        if (!$actor->isSuperadmin) {
            throw new ForbiddenException('Only a superadmin can create new stores.');
        }

        $store = $this->createStore->handle(
            $request->validated('name'),
            $request->validated('slug'),
            $request->validated('currency'),
        );

        return response()->json(['data' => StoreResource::fromDto($store)], 201);
    }
}
