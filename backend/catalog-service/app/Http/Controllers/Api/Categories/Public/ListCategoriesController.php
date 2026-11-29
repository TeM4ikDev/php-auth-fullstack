<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Categories\Public;

use App\Http\Requests\Category\ListCategoriesRequest;
use App\Http\Resources\Category\CategoryResource;
use App\Services\Category\ListPublicCategoriesService;
use Illuminate\Http\JsonResponse;

final class ListCategoriesController
{
    public function __construct(private readonly ListPublicCategoriesService $service) {}

    public function __invoke(ListCategoriesRequest $request): JsonResponse
    {
        return CategoryResource::collection($this->service->execute($request->storeId()))->response();
    }
}
