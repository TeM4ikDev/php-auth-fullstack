<?php

declare(strict_types=1);

namespace App\Services\Conversation;

use App\Dto\Chat\ChatLimitsDto;
use App\Dto\Chat\ChatRequestDto;
use App\Dto\Conversation\ConversationResponseDto;
use App\Dto\Conversation\HistoryResponseDto;
use App\Dto\Conversation\NewConversationDto;
use App\Exceptions\ConversationNotFoundException;
use App\Exceptions\ConversationStoreMismatchException;
use App\Exceptions\StoreRequiredException;
use App\Exceptions\StoreUnavailableException;
use App\Repositories\Interfaces\CatalogRepositoryInterface;
use App\Repositories\Interfaces\ConversationRepositoryInterface;
use DateTimeImmutable;
use Illuminate\Support\Str;

final class ConversationService
{
    private const HISTORY_PAGE = 100;

    public function __construct(
        private readonly ConversationRepositoryInterface $conversations,
        private readonly CatalogRepositoryInterface $catalog,
        private readonly ChatLimitsDto $limits,
    ) {}

    public function resume(ChatRequestDto $request): ConversationResponseDto
    {
        if ($request->conversationId === null) {
            return $this->start($request->userId, $request->storeId);
        }

        $conversation = $this->owned($request->userId, $request->conversationId);

        if ($request->storeId !== null && $request->storeId !== $conversation->storeId) {
            throw new ConversationStoreMismatchException;
        }

        $this->assertActive($conversation->storeId);

        return $conversation;
    }

    public function history(int $userId, string $conversationId): HistoryResponseDto
    {
        $conversation = $this->owned($userId, $conversationId);

        return new HistoryResponseDto($conversation, $this->conversations->messages($conversation->id, self::HISTORY_PAGE));
    }

    public function end(int $userId, string $conversationId): void
    {
        $this->conversations->delete($this->owned($userId, $conversationId)->id);
    }

    public function cleanup(): int
    {
        $now = new DateTimeImmutable;

        return $this->conversations->deleteExpired($now, $this->idleSince($now));
    }

    private function start(int $userId, ?int $storeId): ConversationResponseDto
    {
        if ($storeId === null) {
            $active = $this->catalog->activeStoreIds(2);
            $storeId = count($active) === 1 ? $active[0] : throw new StoreRequiredException;
        }

        $this->assertActive($storeId);

        $now = new DateTimeImmutable;
        $conversation = new NewConversationDto(
            (string) Str::uuid(),
            $userId,
            $storeId,
            $now,
            $now->modify("+{$this->limits->maxHours} hours"),
        );
        $this->conversations->create($conversation);

        return new ConversationResponseDto($conversation->id, $userId, $storeId, $now, $conversation->expiresAt);
    }

    private function owned(int $userId, string $conversationId): ConversationResponseDto
    {
        $conversation = $this->conversations->findById($conversationId);

        if ($conversation === null || $conversation->userId !== $userId) {
            throw new ConversationNotFoundException;
        }

        $now = new DateTimeImmutable;

        if ($conversation->expiresAt <= $now || $conversation->lastActivityAt <= $this->idleSince($now)) {
            $this->conversations->delete($conversation->id);

            throw new ConversationNotFoundException;
        }

        return $conversation;
    }

    private function assertActive(int $storeId): void
    {
        if (! $this->catalog->isStoreActive($storeId)) {
            throw new StoreUnavailableException;
        }
    }

    private function idleSince(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->modify("-{$this->limits->idleMinutes} minutes");
    }
}
