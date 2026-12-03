<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Conversation\ConversationResponseDto;
use App\Dto\Conversation\MessageDto;
use App\Dto\Conversation\NewConversationDto;
use App\Enums\MessageRole;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Repositories\Interfaces\ConversationRepositoryInterface;
use DateTimeImmutable;

final class ConversationRepository implements ConversationRepositoryInterface
{
    public function create(NewConversationDto $conversation): void
    {
        Conversation::query()->create([
            'id' => $conversation->id,
            'user_id' => $conversation->userId,
            'store_id' => $conversation->storeId,
            'last_activity_at' => $conversation->startedAt,
            'expires_at' => $conversation->expiresAt,
        ]);
    }

    public function findById(string $conversationId): ?ConversationResponseDto
    {
        $conversation = Conversation::query()->whereKey($conversationId)->first();

        return $conversation === null ? null : new ConversationResponseDto(
            $conversation->id,
            $conversation->user_id,
            $conversation->store_id,
            $conversation->last_activity_at,
            $conversation->expires_at,
        );
    }

    public function messages(string $conversationId, int $limit): array
    {
        return ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values()
            ->map(static fn (ConversationMessage $message): MessageDto => new MessageDto(
                MessageRole::from($message->role),
                $message->content,
                $message->product_ids,
            ))
            ->all();
    }

    public function addMessage(string $conversationId, MessageDto $message): void
    {
        ConversationMessage::query()->create([
            'conversation_id' => $conversationId,
            'role' => $message->role->value,
            'content' => $message->content,
            'product_ids' => $message->productIds,
        ]);
    }

    public function touch(string $conversationId, DateTimeImmutable $moment): void
    {
        Conversation::query()->whereKey($conversationId)->update(['last_activity_at' => $moment]);
    }

    public function delete(string $conversationId): void
    {
        Conversation::query()->whereKey($conversationId)->delete();
    }

    public function deleteExpired(DateTimeImmutable $now, DateTimeImmutable $idleSince): int
    {
        return Conversation::query()
            ->where('expires_at', '<=', $now)
            ->orWhere('last_activity_at', '<=', $idleSince)
            ->delete();
    }
}
