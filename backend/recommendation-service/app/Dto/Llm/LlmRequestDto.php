<?php

declare(strict_types=1);

namespace App\Dto\Llm;

final readonly class LlmRequestDto
{
    public function __construct(
        public array $messages,
        public int $maxTokens,
    ) {}
}
