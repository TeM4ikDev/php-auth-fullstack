<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\EditPricePointRequest;
use App\Services\Product\EditPricePointService;
use Illuminate\Http\JsonResponse;

final class EditPricePointController
{
    public function __construct(private readonly EditPricePointService $service) {}

    public function __invoke(EditPricePointRequest $request): JsonResponse
    {
        $this->service->execute($request->toDto());

        return response()->json(status: 204);
    }
}
