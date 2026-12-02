<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StripeWebhookRequest;
use App\Services\Payment\HandleStripeWebhookService;
use Illuminate\Http\JsonResponse;

final class StripeWebhookController
{
    public function __construct(private readonly HandleStripeWebhookService $handleWebhook) {}

    public function __invoke(StripeWebhookRequest $request): JsonResponse
    {
        $this->handleWebhook->execute($request->toDto());

        return response()->json(['status' => 'ok']);
    }
}
