<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Recommendations;

use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;
use Illuminate\Http\JsonResponse;

final class ReindexController
{
    public function __construct(private readonly ProductDocumentRepositoryInterface $products) {}

    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => ['queued' => $this->products->markAllPending()]], 202);
    }
}
