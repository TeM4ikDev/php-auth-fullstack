<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Conversations;

use App\Http\Requests\AuthenticatedRequest;
use App\Http\Requests\ConversationRequest;
use App\Http\Resources\ConversationResource;
use App\Services\Conversation\ConversationService;

final class GetConversationController
{
    public function __construct(private readonly ConversationService $service) {}

    public function __invoke(ConversationRequest $request, string $conversationId): ConversationResource
    {
        return new ConversationResource($this->service->history($request->actor()->userId, $conversationId));
    }
}
