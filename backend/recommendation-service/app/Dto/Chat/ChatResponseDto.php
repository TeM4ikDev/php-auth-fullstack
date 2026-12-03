<?php

declare(strict_types=1);

namespace App\Dto\Chat;

final readonly class ChatResponseDto
{
    public function __construct(
        public string $conversationId,
        public int $storeId,
        public string $answer,
        public ExtractedFiltersResponseDto $filters,
        public array $products,
        public bool $degraded,
        public array $suggestions = [],
    ) {}
}
