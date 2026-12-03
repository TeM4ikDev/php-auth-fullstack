<?php

declare(strict_types=1);

namespace App\Dto\Llm;

use App\Enums\MessageRole;

final readonly class LlmMessageDto
{
    public function __construct(
        public MessageRole $role,
        public string $content,
    ) {}

    public function toArray(): array
    {
        return ['role' => $this->role->value, 'content' => $this->content];
    }
}
