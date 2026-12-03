<?php

declare(strict_types=1);

namespace App\Dto\Chat;

final readonly class AnswerRequestDto
{
    public function __construct(
        public string $message,
        public string $wanted,
        public array $candidates,
        public int $limit,
        public bool $priceHistoryRequested,
        public array $earlier = [],
    ) {}
}
