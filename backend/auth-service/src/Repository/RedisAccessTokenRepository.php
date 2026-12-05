<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\AccessTokenDto;
use App\Dto\RefreshTokenDto;
use Predis\Client;

final class RedisAccessTokenRepository implements AccessTokenRepositoryInterface
{
    private const KEY_PREFIX = 'access:session:';

    public function __construct(private readonly Client $redis)
    {
    }

    public function remember(RefreshTokenDto $session, AccessTokenDto $token): void
    {
        $key = $this->key($session);

        $this->redis->hset($key, $token->jti, (string) $token->expiresAt);
        $this->redis->expireat($key, $token->expiresAt);
    }

    public function pull(RefreshTokenDto $session): array
    {
        $key = $this->key($session);
        $stored = $this->redis->hgetall($key);
        $this->redis->del([$key]);
        $tokens = [];

        foreach ($stored as $jti => $expiresAt) {
            $tokens[] = new AccessTokenDto((string) $jti, (int) $expiresAt);
        }

        return $tokens;
    }

    private function key(RefreshTokenDto $session): string
    {
        return self::KEY_PREFIX . $session->userId . ':' . $session->sessionId;
    }
}
