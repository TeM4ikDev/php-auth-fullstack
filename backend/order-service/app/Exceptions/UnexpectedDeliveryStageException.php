<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\OrderStage;

final class UnexpectedDeliveryStageException extends EntityConflictException
{
    public function __construct(OrderStage $next)
    {
        parent::__construct("The next delivery stage of this order is {$next->value}.");
    }
}
