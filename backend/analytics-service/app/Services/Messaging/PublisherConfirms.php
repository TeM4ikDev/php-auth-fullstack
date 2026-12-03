<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Exceptions\MessageNotConfirmedException;
use PhpAmqpLib\Channel\AMQPChannel;

final class PublisherConfirms
{
    private const TIMEOUT_SECONDS = 5;

    public function enable(AMQPChannel $channel): void
    {
        $channel->set_nack_handler(static fn () => throw new MessageNotConfirmedException);
        $channel->confirm_select();
    }

    public function await(AMQPChannel $channel): void
    {
        $channel->wait_for_pending_acks(self::TIMEOUT_SECONDS);
    }
}
