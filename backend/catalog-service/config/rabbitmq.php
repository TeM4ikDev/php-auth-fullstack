<?php

declare(strict_types=1);

return [
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'guest'),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),

    // exchange общий со всеми сервисами (topic) — очереди и DLQ свои, с префиксом catalog_
    'exchange' => 'app_events',
    'queue' => 'catalog_service_events',
    'retry_exchange' => 'catalog_retry',
    'requeue_exchange' => 'catalog_requeue',
    'dlx_exchange' => 'catalog_dlx',
    'dlq_queue' => 'catalog_service_events.dlq',

    'retry_delays_ms' => [5_000, 25_000, 125_000],
    'retry_max_attempts' => 3,
];
