<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Attributes;

use App\Services\Attribute\DeleteAttributeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteAttributeController
{
    public function __construct(private readonly DeleteAttributeService $service) {}

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $this->service->execute($storeId, $id);

        return response()->json(null, 204);
    }
}
