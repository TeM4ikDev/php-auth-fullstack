<?php

declare(strict_types=1);

namespace App\Dto\Conversation;

final readonly class HistoryResponseDto
{
    public function __construct(
        public ConversationResponseDto $conversation,
        public array $messages,
    ) {}
}
