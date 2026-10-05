<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\SetStock;
use App\Http\Requests\Admin\SetStockRequest;
use App\Http\Resources\StockResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class SetStockController
{
    public function __construct(
        private readonly SetStock $setStock,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(SetStockRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $stock = $this->setStock->handle($storeId, $id, (int) $request->validated('quantity'));

        $this->cache->invalidateProducts($storeId);

        return response()->json(['data' => StockResource::fromDto($stock)]);
    }
}
