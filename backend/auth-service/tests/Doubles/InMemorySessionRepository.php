<?php

declare(strict_types=1);

namespace Tests\Doubles;

use App\Dto\SessionDto;
use App\Repository\SessionRepositoryInterface;

final class InMemorySessionRepository implements SessionRepositoryInterface
{
    private array $sessions = [];

    public function start(SessionDto $session, int $ttlSeconds): void
    {
        $this->sessions[$session->userId][$session->sessionId] = $session;
    }

    public function touch(int $userId, string $sessionId, int $ttlSeconds): void {}

    public function exists(int $userId, string $sessionId): bool
    {
        return isset($this->sessions[$userId][$sessionId]);
    }

    public function end(int $userId, string $sessionId): void
    {
        unset($this->sessions[$userId][$sessionId]);
    }

    public function endAll(int $userId): void
    {
        unset($this->sessions[$userId]);
    }

    public function listFor(int $userId): array
    {
        return array_values($this->sessions[$userId] ?? []);
    }
}
