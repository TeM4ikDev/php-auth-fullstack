<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Conversations;

use App\Http\Requests\ConversationRequest;
use App\Services\Conversation\ConversationService;
use Illuminate\Http\JsonResponse;

final class DeleteConversationController
{
    public function __construct(private readonly ConversationService $service) {}

    public function __invoke(ConversationRequest $request, string $conversationId): JsonResponse
    {
        $this->service->end($request->actor()->userId, $conversationId);

        return response()->json(status: 204);
    }
}
