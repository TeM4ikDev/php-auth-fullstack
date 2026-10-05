<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\DeleteProduct;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteProductController
{
    public function __construct(
        private readonly DeleteProduct $deleteProduct,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $this->deleteProduct->handle($storeId, $id);

        $this->cache->invalidateProducts($storeId);

        return response()->json(null, 204);
    }
}
