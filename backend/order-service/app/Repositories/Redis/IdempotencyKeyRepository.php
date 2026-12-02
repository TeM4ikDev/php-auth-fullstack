<?php

declare(strict_types=1);

namespace App\Repositories\Redis;

use App\Repositories\Interfaces\IdempotencyKeyRepositoryInterface;
use Illuminate\Contracts\Redis\Factory;

final class IdempotencyKeyRepository implements IdempotencyKeyRepositoryInterface
{
    private const KEY_PREFIX = 'order:idempotency:';

    private const IN_PROGRESS_TTL_SECONDS = 60;

    private const RESULT_TTL_SECONDS = 86400;

    public function __construct(private readonly Factory $redis) {}

    public function claim(int $userId, string $key): bool
    {
        return (bool) $this->redis->connection('default')->command(
            'set',
            [$this->key($userId, $key), '', 'EX', self::IN_PROGRESS_TTL_SECONDS, 'NX'],
        );
    }

    public function getOrderId(int $userId, string $key): ?string
    {
        $value = (string) $this->redis->connection('default')->command('get', [$this->key($userId, $key)]);

        return $value === '' ? null : $value;
    }

    public function remember(int $userId, string $key, string $orderId): void
    {
        $this->redis->connection('default')->command(
            'set',
            [$this->key($userId, $key), $orderId, 'EX', self::RESULT_TTL_SECONDS],
        );
    }

    public function forget(int $userId, string $key): void
    {
        $this->redis->connection('default')->command('del', [$this->key($userId, $key)]);
    }

    private function key(int $userId, string $key): string
    {
        return self::KEY_PREFIX.$userId.':'.hash('sha256', $key);
    }
}
