<?php

declare(strict_types=1);

return [
    'payment_margin_seconds' => (int) env('ORDER_PAYMENT_MARGIN_SECONDS', 120),
    'reservation_timeout_minutes' => (int) env('ORDER_RESERVATION_TIMEOUT_MINUTES', 15),
    'demo_delivery' => filter_var(env('ORDER_DEMO_DELIVERY', false), FILTER_VALIDATE_BOOL),
    'demo_stage_seconds' => (int) env('ORDER_DEMO_STAGE_SECONDS', 60),
];
