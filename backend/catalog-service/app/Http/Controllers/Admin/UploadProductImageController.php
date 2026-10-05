<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\UploadProductImage;
use App\Http\Requests\Admin\UploadProductImageRequest;
use App\Http\Resources\ProductImageResource;
use App\Infrastructure\Cache\CatalogCache;
use Illuminate\Http\JsonResponse;

final class UploadProductImageController
{
    public function __construct(
        private readonly UploadProductImage $uploadProductImage,
        private readonly CatalogCache $cache,
    ) {
    }

    public function __invoke(UploadProductImageRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $file = $request->uploadedImage();

        $image = $this->uploadProductImage->handle(
            $storeId,
            $id,
            $file->getClientOriginalName(),
            $file->extension(),
            (string) $file->getMimeType(),
            $file->get(),
        );

        $this->cache->invalidateProducts($storeId);

        return response()->json(['data' => ProductImageResource::fromDto($image)], 201);
    }
}
