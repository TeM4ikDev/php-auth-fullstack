<?php

declare(strict_types=1);

namespace App\Dto\Chat;

final readonly class ComposedAnswerDto
{
    public function __construct(
        public string $answer,
        public array $products,
        public bool $degraded,
        public array $suggestions = [],
    ) {}
}
