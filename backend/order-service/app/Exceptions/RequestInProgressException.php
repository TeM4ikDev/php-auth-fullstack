<?php

declare(strict_types=1);

namespace App\Exceptions;

final class RequestInProgressException extends EntityConflictException
{
    public function __construct()
    {
        parent::__construct('A request with this idempotency key is still being processed.');
    }
}
