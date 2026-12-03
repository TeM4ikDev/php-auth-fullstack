<?php

declare(strict_types=1);

return [
    'url' => env('CATALOG_URL', 'http://catalog-nginx:80'),
    'timeout_seconds' => (int) env('CATALOG_TIMEOUT_SECONDS', 5),
    'attempts' => 2,
    'retry_delay_ms' => 200,
];
