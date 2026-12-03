<?php

declare(strict_types=1);

namespace App\Dto\Conversation;

use App\Enums\MessageRole;

final readonly class MessageDto
{
    public function __construct(
        public MessageRole $role,
        public string $content,
        public array $productIds,
    ) {}
}
