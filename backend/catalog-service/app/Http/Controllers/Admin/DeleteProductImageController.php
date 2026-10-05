<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\DeleteProductImage;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteProductImageController
{
    public function __construct(
        private readonly DeleteProductImage $deleteProductImage,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(Request $request, int $id, int $imageId): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');

        $this->deleteProductImage->handle($storeId, $id, $imageId);

        $this->cache->invalidateProducts($storeId);

        return response()->json(null, 204);
    }
}
