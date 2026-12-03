<?php

declare(strict_types=1);

return [
    'message_max_length' => 500,
    'history_limit' => 8,
    'idle_minutes' => 30,
    'max_hours' => 24,
    'default_limit' => 4,
    'max_limit' => 10,
    'candidates' => 12,
    'relevance_threshold' => (float) env('RECOMMENDATION_RELEVANCE_THRESHOLD', 0.8),
    'messages_per_minute' => (int) env('RECOMMENDATION_MESSAGES_PER_MINUTE', 10),
];
