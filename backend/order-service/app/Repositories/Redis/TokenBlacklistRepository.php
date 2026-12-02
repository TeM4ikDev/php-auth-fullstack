<?php

declare(strict_types=1);

namespace App\Repositories\Redis;

use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use Illuminate\Contracts\Redis\Factory;

final class TokenBlacklistRepository implements TokenBlacklistRepositoryInterface
{
    private const KEY_PREFIX = 'blacklist:';

    public function __construct(private readonly Factory $redis)
    {
    }

    public function isRevoked(string $jti): bool
    {
        return (int) $this->redis->connection('default')->command('exists', [self::KEY_PREFIX . $jti]) > 0;
    }
}
