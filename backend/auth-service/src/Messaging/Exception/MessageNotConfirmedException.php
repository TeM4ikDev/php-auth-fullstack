<?php

declare(strict_types=1);

namespace App\Messaging\Exception;

use RuntimeException;

final class MessageNotConfirmedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The broker did not accept the message.');
    }
}
