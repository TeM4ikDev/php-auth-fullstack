<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Messaging\RelayOutboxService;
use Illuminate\Console\Command;

final class OutboxRelayCommand extends Command
{
    private const POLL_SECONDS = 2;

    protected $signature = 'catalog:outbox-relay';

    protected $description = 'Relay outbox_events to RabbitMQ';

    public function __construct(private readonly RelayOutboxService $relay)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('catalog:outbox-relay started.');

        while (true) {
            if ($this->relay->execute() === 0) {
                sleep(self::POLL_SECONDS);
            }
        }
    }
}
