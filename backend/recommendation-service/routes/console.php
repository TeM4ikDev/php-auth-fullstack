<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('recommendation:embed')->everyMinute()->withoutOverlapping();
Schedule::command('recommendation:cleanup')->everyTenMinutes();
