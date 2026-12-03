<?php

declare(strict_types=1);

use App\Config\EnvLoader;
use App\Container\Container;
use App\Messaging\OutboxReplay;

require __DIR__ . '/vendor/autoload.php';

$basePath = __DIR__;

EnvLoader::load($basePath . '/.env');

$container = new Container();
(require $basePath . '/config/services.php')($container);

$sent = $container->get(OutboxReplay::class)->replay('user.registered', $argv[1] ?? 'analytics_service_events');

echo "Sent {$sent} events.\n";
