<?php

declare(strict_types=1);

namespace App\Dto\Chat;

final readonly class ChatLimitsDto
{
    public function __construct(
        public int $historyLimit,
        public int $idleMinutes,
        public int $maxHours,
        public int $candidates,
        public float $relevanceThreshold,
    ) {}
}
