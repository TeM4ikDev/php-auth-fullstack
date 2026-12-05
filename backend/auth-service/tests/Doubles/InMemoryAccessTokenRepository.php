<?php

declare(strict_types=1);

namespace Tests\Doubles;

use App\Dto\AccessTokenDto;
use App\Dto\RefreshTokenDto;
use App\Repository\AccessTokenRepositoryInterface;

final class InMemoryAccessTokenRepository implements AccessTokenRepositoryInterface
{
    private array $tokens = [];

    public function remember(RefreshTokenDto $session, AccessTokenDto $token): void
    {
        $this->tokens[$session->userId . ':' . $session->sessionId][] = $token;
    }

    public function pull(RefreshTokenDto $session): array
    {
        $key = $session->userId . ':' . $session->sessionId;
        $tokens = $this->tokens[$key] ?? [];
        unset($this->tokens[$key]);

        return $tokens;
    }
}
