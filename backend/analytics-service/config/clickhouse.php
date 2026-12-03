<?php

declare(strict_types=1);

return [
    'url' => env('CLICKHOUSE_URL', 'http://clickhouse:8123'),
    'database' => env('CLICKHOUSE_DB', 'analytics'),
    'user' => env('CLICKHOUSE_USER'),
    'password' => env('CLICKHOUSE_PASSWORD'),
    'timeout_seconds' => (int) env('CLICKHOUSE_TIMEOUT_SECONDS', 10),
];
