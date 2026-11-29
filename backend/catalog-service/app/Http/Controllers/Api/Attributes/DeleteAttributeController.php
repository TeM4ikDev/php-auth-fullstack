<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Attributes;

use App\Http\Requests\StoreScopedRequest;
use App\Services\Attribute\DeleteAttributeService;
use Illuminate\Http\JsonResponse;

final class DeleteAttributeController
{
    public function __construct(private readonly DeleteAttributeService $service) {}

    public function __invoke(StoreScopedRequest $request, int $id): JsonResponse
    {
        $this->service->execute($request->storeId(), $id);

        return response()->json(status: 204);
    }
}
