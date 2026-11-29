<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Http\Requests\CatalogAdminRequest;
use App\Services\Store\DeleteStoreService;
use Illuminate\Http\JsonResponse;

final class DeleteStoreController
{
    public function __construct(private readonly DeleteStoreService $service) {}

    public function __invoke(CatalogAdminRequest $request, int $id): JsonResponse
    {
        $this->service->execute($request->actor(), $id);

        return response()->json(status: 204);
    }
}
