<?php

declare(strict_types=1);

namespace App\Dto\Chat;

final readonly class ChatRequestDto
{
    public function __construct(
        public int $userId,
        public string $message,
        public ?string $conversationId,
        public ?int $storeId,
        public ChatFiltersDto $filters,
        public int $limit,
    ) {}
}
