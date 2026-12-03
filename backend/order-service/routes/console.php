<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('order:expire')->everyMinute();
Schedule::command('order:refund-pending')->everyMinute();
Schedule::command('order:advance-deliveries')->everyTenSeconds()->when(static fn (): bool => (bool) config('order.demo_delivery'));
