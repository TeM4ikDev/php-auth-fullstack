<?php

declare(strict_types=1);

namespace App\Exceptions;

final class StoreRequiredException extends BusinessRuleException
{
    public function __construct()
    {
        parent::__construct('Choose a store to start a conversation.');
    }
}
