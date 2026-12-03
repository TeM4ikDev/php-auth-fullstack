<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Conversation\ConversationResponseDto;
use App\Dto\Conversation\MessageDto;
use App\Dto\Conversation\NewConversationDto;
use DateTimeImmutable;

interface ConversationRepositoryInterface
{
    public function create(NewConversationDto $conversation): void;

    public function findById(string $conversationId): ?ConversationResponseDto;

    public function messages(string $conversationId, int $limit): array;

    public function addMessage(string $conversationId, MessageDto $message): void;

    public function touch(string $conversationId, DateTimeImmutable $moment): void;

    public function delete(string $conversationId): void;

    public function deleteExpired(DateTimeImmutable $now, DateTimeImmutable $idleSince): int;
}
