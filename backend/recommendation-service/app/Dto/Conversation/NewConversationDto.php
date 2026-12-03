<?php

declare(strict_types=1);

namespace App\Dto\Conversation;

use DateTimeImmutable;

final readonly class NewConversationDto
{
    public function __construct(
        public string $id,
        public int $userId,
        public int $storeId,
        public DateTimeImmutable $startedAt,
        public DateTimeImmutable $expiresAt,
    ) {}
}
