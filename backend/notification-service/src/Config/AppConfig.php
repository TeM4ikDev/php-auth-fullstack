<?php

declare(strict_types=1);

namespace App\Config;

final class AppConfig
{
    private const DEFAULT_CORS_ORIGINS = 'http://localhost:8081,http://localhost:8082';

    public function __construct(
        public readonly array $corsAllowedOrigins,
    ) {
    }

    public static function fromConfig(Config $config): self
    {
        $origins = $config->get('CORS_ALLOWED_ORIGINS', self::DEFAULT_CORS_ORIGINS) ?? '';

        return new self(
            array_values(array_filter(
                array_map(trim(...), explode(',', $origins)),
                static fn (string $origin): bool => $origin !== '',
            )),
        );
    }
}
