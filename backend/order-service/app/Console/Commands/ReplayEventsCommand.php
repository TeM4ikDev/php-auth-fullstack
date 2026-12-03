<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Messaging\ReplayEventsService;
use Illuminate\Console\Command;

final class ReplayEventsCommand extends Command
{
    protected $signature = 'order:replay-events {queue=analytics_service_events}';

    protected $description = 'Send past order events again to one queue, without touching other consumers';

    public function __construct(private readonly ReplayEventsService $replay)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info("Sent {$this->replay->execute($this->argument('queue'))} events.");

        return self::SUCCESS;
    }
}
