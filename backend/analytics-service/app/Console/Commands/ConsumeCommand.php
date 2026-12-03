<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\EventType;
use App\Repositories\Interfaces\SchemaRepositoryInterface;
use App\Services\Messaging\ConsumedMessageHandler;
use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RabbitMqConnectionFactory;
use App\Services\Messaging\RetryTopology;
use Illuminate\Console\Command;
use PhpAmqpLib\Message\AMQPMessage;

final class ConsumeCommand extends Command
{
    protected $signature = 'analytics:consume';

    protected $description = 'Consume user, order and search events from RabbitMQ';

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
        private readonly RetryTopology $topology,
        private readonly ConsumedMessageHandler $messages,
        private readonly SchemaRepositoryInterface $schema,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->schema->install();

        $connection = $this->connections->create();
        $channel = $connection->channel();

        $this->topology->declare($channel);

        foreach (EventType::cases() as $event) {
            $channel->queue_bind($this->config->queue, $this->config->exchange, $event->value);
        }

        $channel->basic_qos(0, 1, false);
        $channel->basic_consume($this->config->queue, '', false, false, false, false, $this->onMessage(...));

        $this->info('analytics:consume started, waiting for events...');

        while ($channel->is_consuming()) {
            $channel->wait();
        }

        return self::SUCCESS;
    }

    private function onMessage(AMQPMessage $message): void
    {
        $headers = $message->has('application_headers') ? $message->get('application_headers')->getNativeData() : [];

        $problem = $this->messages->handle($message->getBody(), $headers);

        if ($problem !== null) {
            $this->error($problem);
        }

        $message->ack();
    }
}
