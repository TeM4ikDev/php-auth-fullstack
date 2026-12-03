<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Recommendations;

use App\Http\Requests\ChatRequest;
use App\Http\Resources\ChatResource;
use App\Services\Chat\ChatService;

final class ChatController
{
    public function __construct(private readonly ChatService $service) {}

    public function __invoke(ChatRequest $request): ChatResource
    {
        return new ChatResource($this->service->execute($request->toDto()));
    }
}
