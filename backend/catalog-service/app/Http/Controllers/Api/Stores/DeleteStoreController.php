<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Stores;

use App\Services\Store\DeleteStoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteStoreController
{
    public function __construct(private readonly DeleteStoreService $service) {}

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $this->service->execute($request->attributes->get('catalogActor'), $id);

        return response()->json(null, 204);
    }
}
