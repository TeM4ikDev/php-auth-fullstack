<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\DeletePricePointRequest;
use App\Services\Product\DeletePricePointService;
use Illuminate\Http\JsonResponse;

final class DeletePricePointController
{
    public function __construct(private readonly DeletePricePointService $service) {}

    public function __invoke(DeletePricePointRequest $request): JsonResponse
    {
        $this->service->execute($request->toDto());

        return response()->json(status: 204);
    }
}
