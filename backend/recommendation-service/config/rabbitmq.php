<?php

declare(strict_types=1);

return [
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER'),
    'password' => env('RABBITMQ_PASSWORD'),

    'exchange' => 'app_events',
    'queue' => 'recommendation_service_events',
    'retry_exchange' => 'recommendation_retry',
    'requeue_exchange' => 'recommendation_requeue',
    'dlx_exchange' => 'recommendation_dlx',
    'dlq_queue' => 'recommendation_service_events.dlq',

    'retry_delays_ms' => [5_000, 25_000, 125_000],
    'retry_max_attempts' => 3,
    'message_properties' => [
        'content_type' => 'application/json',
        'delivery_mode' => 2,
    ],
];
