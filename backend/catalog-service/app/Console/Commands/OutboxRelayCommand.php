<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Messaging\EventEnvelope;
use App\Messaging\EventPublisherInterface;
use App\Models\OutboxEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class OutboxRelayCommand extends Command
{
    private const BATCH_LIMIT = 50;

    private const POLL_SECONDS = 2;

    protected $signature = 'catalog:outbox-relay';

    protected $description = 'Relay outbox_events to RabbitMQ';

    public function __construct(private readonly EventPublisherInterface $publisher)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('catalog:outbox-relay started.');

        while (true) {
            if ($this->relayBatch() === 0) {
                sleep(self::POLL_SECONDS);
            }
        }
    }

    /** Единственный процесс на сервис — обычный FOR UPDATE без SKIP LOCKED достаточен. */
    private function relayBatch(): int
    {
        return DB::transaction(function (): int {
            $rows = OutboxEvent::query()
                ->whereNull('published_at')
                ->orderBy('id')
                ->limit(self::BATCH_LIMIT)
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                $this->publishOne($row);
            }

            return $rows->count();
        });
    }

    private function publishOne(OutboxEvent $row): void
    {
        try {
            $envelope = EventEnvelope::fromOutboxRow([
                'event_id' => $row->event_id,
                'routing_key' => $row->routing_key,
                'occurred_at' => $row->occurred_at,
                'payload' => json_encode($row->payload, JSON_THROW_ON_ERROR),
            ]);

            $this->publisher->publish($envelope->type, $envelope->toArray());

            $row->update(['published_at' => now()]);
        } catch (Throwable $e) {
            $row->update(['attempts' => $row->attempts + 1, 'last_error' => $e->getMessage()]);
        }
    }
}
