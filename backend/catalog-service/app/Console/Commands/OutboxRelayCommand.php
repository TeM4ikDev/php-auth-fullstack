<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Service\PublishOutboxBatch;
use Illuminate\Console\Command;

final class OutboxRelayCommand extends Command
{
    private const BATCH_LIMIT = 50;

    private const POLL_SECONDS = 2;

    protected $signature = 'catalog:outbox-relay';

    protected $description = 'Relay outbox_events to RabbitMQ';

    public function __construct(private readonly PublishOutboxBatch $publishOutboxBatch)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('catalog:outbox-relay started.');

        while (true) {
            $published = $this->publishOutboxBatch->handle(self::BATCH_LIMIT);

            if ($published === 0) {
                sleep(self::POLL_SECONDS);
            }
        }
    }
}
