<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Dto\Messaging\RetryMessageDto;

interface RetryPublisherInterface
{
    public function scheduleRetry(RetryMessageDto $failed): void;

    public function sendToDlq(RetryMessageDto $exhausted): void;
}
