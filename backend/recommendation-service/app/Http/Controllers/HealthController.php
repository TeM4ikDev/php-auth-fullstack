<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Health\HealthService;
use Illuminate\Http\JsonResponse;

final class HealthController
{
    public function __construct(private readonly HealthService $health) {}

    public function __invoke(): JsonResponse
    {
        $report = $this->health->check();

        return response()->json(
            [
                'status' => $report->embeddings ? 'ok' : 'degraded',
                'embeddings' => $report->embeddings,
                'indexedProducts' => $report->indexedProducts,
                'pendingProducts' => $report->pendingProducts,
            ],
            $report->embeddings ? 200 : 503,
        );
    }
}
