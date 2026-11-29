<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Messaging\ConsumedMessageHandler;
use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RabbitMqConnectionFactory;
use App\Services\Messaging\RetryTopology;
use Illuminate\Console\Command;
use PhpAmqpLib\Message\AMQPMessage;

final class ConsumeCommand extends Command
{
    protected $signature = 'catalog:consume';

    protected $description = 'Consume order.created / order.paid / stock.release_requested from RabbitMQ';

    public function __construct(
        private readonly RabbitMqConnectionFactory $connections,
        private readonly RabbitMqConfig $config,
        private readonly RetryTopology $topology,
        private readonly ConsumedMessageHandler $messages,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $connection = $this->connections->create();
        $channel = $connection->channel();

        $this->topology->declare($channel);

        foreach (ConsumedMessageHandler::CONSUMED_EVENTS as $event) {
            $channel->queue_bind($this->config->queue, $this->config->exchange, $event->value);
        }

        $channel->basic_qos(0, 1, false);
        $channel->basic_consume($this->config->queue, '', false, false, false, false, $this->onMessage(...));

        $this->info('catalog:consume started, waiting for events...');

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
