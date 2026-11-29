<?php

declare(strict_types=1);

namespace App\Services\Config;

use Illuminate\Contracts\Config\Repository;
use RuntimeException;

final class RequiredSecretsGuard
{
    private const REQUIRED = [
        'jwt.secret',
        'database.connections.pgsql.password',
        'rabbitmq.user',
        'rabbitmq.password',
        'filesystems.disks.media.key',
        'filesystems.disks.media.secret',
    ];

    public function __construct(private readonly Repository $config) {}

    public function assertConfigured(): void
    {
        foreach (self::REQUIRED as $key) {
            if ((string) $this->config->get($key) === '') {
                throw new RuntimeException("Required configuration value \"{$key}\" is empty.");
            }
        }
    }
}
