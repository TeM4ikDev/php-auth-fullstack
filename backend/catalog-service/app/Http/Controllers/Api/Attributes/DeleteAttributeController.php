<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Attributes;

use App\Repositories\Interfaces\AttributeRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteAttributeController
{
    public function __construct(private readonly AttributeRepositoryInterface $attributes)
    {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $this->attributes->delete($storeId, $id);

        return response()->json(null, 204);
    }
}
