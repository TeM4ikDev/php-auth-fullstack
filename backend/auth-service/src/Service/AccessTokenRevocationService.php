<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\RefreshTokenDto;
use App\Repository\AccessTokenRepositoryInterface;
use App\Repository\TokenBlacklistRepositoryInterface;

final class AccessTokenRevocationService
{
    public function __construct(
        private readonly AccessTokenRepositoryInterface $accessTokens,
        private readonly TokenBlacklistRepositoryInterface $blacklist,
    ) {
    }

    public function revokeForSession(RefreshTokenDto $session): void
    {
        foreach ($this->accessTokens->pull($session) as $token) {
            $this->blacklist->revoke($token->jti, $token->expiresAt - time());
        }
    }
}
