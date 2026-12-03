<?php

declare(strict_types=1);

namespace App\Dto\Llm;

final readonly class LlmConfigDto
{
    public function __construct(
        public string $url,
        public string $apiKey,
        public string $model,
        public string $reasoningEffort,
        public int $timeoutSeconds,
        public array $retryDelaysMs,
    ) {}
}
