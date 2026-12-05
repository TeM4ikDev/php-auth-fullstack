<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\RefreshTokenDto;
use App\Repository\RefreshTokenRepositoryInterface;
use App\Repository\SessionRepositoryInterface;

final class SessionRevocationService
{
    public function __construct(
        private readonly SessionRepositoryInterface $sessions,
        private readonly RefreshTokenRepositoryInterface $refreshTokens,
        private readonly AccessTokenRevocationService $accessTokens,
    ) {
    }

    public function revokeAllSessions(int $userId): void
    {
        foreach ($this->sessions->listFor($userId) as $session) {
            $this->refreshTokens->deleteForSession($userId, $session->sessionId);
            $this->accessTokens->revokeForSession(new RefreshTokenDto($userId, $session->sessionId));
        }

        $this->sessions->endAll($userId);
    }
}
