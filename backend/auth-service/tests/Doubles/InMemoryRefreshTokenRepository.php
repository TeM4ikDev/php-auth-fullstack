<?php

declare(strict_types=1);

namespace Tests\Doubles;

use App\Dto\RefreshTokenDto;
use App\Repository\RefreshTokenRepositoryInterface;

final class InMemoryRefreshTokenRepository implements RefreshTokenRepositoryInterface
{
    private array $tokens = [];

    public function store(string $refreshToken, int $userId, string $sessionId, int $ttlSeconds): void
    {
        $this->tokens[$refreshToken] = new RefreshTokenDto($userId, $sessionId);
    }

    public function findByToken(string $refreshToken): ?RefreshTokenDto
    {
        return $this->tokens[$refreshToken] ?? null;
    }

    public function delete(string $refreshToken): bool
    {
        $existed = isset($this->tokens[$refreshToken]);
        unset($this->tokens[$refreshToken]);

        return $existed;
    }

    public function deleteForSession(int $userId, string $sessionId): void
    {
        foreach ($this->tokens as $token => $dto) {
            if ($dto->userId === $userId && $dto->sessionId === $sessionId) {
                unset($this->tokens[$token]);
            }
        }
    }
}
