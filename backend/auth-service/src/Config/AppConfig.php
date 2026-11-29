<?php

declare(strict_types=1);

namespace App\Config;

final class AppConfig
{
    private const DEFAULT_CORS_ORIGINS = 'http://localhost:5173,http://127.0.0.1:5173';

    private const RATE_LIMIT_WINDOW_SECONDS = 60;

    private const RATE_LIMIT_DEFAULT_LIMIT = 60;

    private const RATE_LIMIT_STRICT_LIMIT = 5;

    private const RATE_LIMIT_STRICT_PATHS = ['/api/auth/login', '/api/auth/register', '/api/auth/refresh'];

    private const DEFAULT_CLIENT_URL = 'http://localhost:8081';

    public function __construct(
        public readonly array $corsAllowedOrigins,
        public readonly int $rateLimitWindowSeconds,
        public readonly int $rateLimitDefaultLimit,
        public readonly int $rateLimitStrictLimit,
        public readonly array $rateLimitStrictPaths,
        public readonly string $clientUrl,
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
            self::RATE_LIMIT_WINDOW_SECONDS,
            self::RATE_LIMIT_DEFAULT_LIMIT,
            self::RATE_LIMIT_STRICT_LIMIT,
            self::RATE_LIMIT_STRICT_PATHS,
            $config->get('CLIENT_URL', self::DEFAULT_CLIENT_URL),
        );
    }
}
