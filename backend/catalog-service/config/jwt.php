<?php

declare(strict_types=1);

return [
    // Общий секрет с auth-service/notification-service — токены должны декодироваться одинаково.
    'secret' => env('JWT_SECRET'),
    'algorithm' => 'HS256',
];
