<?php

declare(strict_types=1);

namespace App\Repositories\Redis;

use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use Illuminate\Contracts\Redis\Factory;

final class TokenBlacklistRepository implements TokenBlacklistRepositoryInterface
{
    // Тот же префикс и то же логическое подключение (db 0), что у auth-service/notification-service —
    // все три сервиса читают/пишут один и тот же Redis.
    private const KEY_PREFIX = 'blacklist:';

    public function __construct(private readonly Factory $redis)
    {
    }

    public function isRevoked(string $jti): bool
    {
        return $this->redis->connection('default')->exists(self::KEY_PREFIX . $jti) > 0;
    }
}
