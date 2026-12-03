<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ConversationNotFoundException extends EntityNotFoundException
{
    public function __construct()
    {
        parent::__construct('The conversation does not exist or has expired.');
    }
}
