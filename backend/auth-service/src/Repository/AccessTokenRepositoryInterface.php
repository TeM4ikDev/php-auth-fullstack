<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\AccessTokenDto;
use App\Dto\RefreshTokenDto;

interface AccessTokenRepositoryInterface
{
    public function remember(RefreshTokenDto $session, AccessTokenDto $token): void;

    public function pull(RefreshTokenDto $session): array;
}
