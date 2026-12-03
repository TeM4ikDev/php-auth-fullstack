<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ConversationStoreMismatchException extends EntityConflictException
{
    public function __construct()
    {
        parent::__construct('This conversation belongs to another store.');
    }
}
