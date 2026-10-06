<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Products;

use App\Http\Requests\Product\UploadProductImageRequest;
use App\Http\Resources\Product\ProductImageResource;
use App\Services\Product\UploadProductImageService;
use Illuminate\Http\JsonResponse;

final class UploadProductImageController
{
    public function __construct(private readonly UploadProductImageService $service)
    {
    }

    public function __invoke(UploadProductImageRequest $request, int $id): JsonResponse
    {
        $storeId = (int) $request->attributes->get('storeId');
        $file = $request->uploadedImage();

        $image = $this->service->execute(
            $storeId,
            $id,
            $file->getClientOriginalName(),
            (string) $file->extension(),
            (string) $file->getMimeType(),
            $file->get(),
        );

        return (new ProductImageResource($image))->response()->setStatusCode(201);
    }
}
