<?php

declare(strict_types=1);

namespace App\Enums;

enum ReservationStatus: string
{
    case Reserved = 'reserved';
    case Committed = 'committed';
    case Released = 'released';
    case Expired = 'expired';
    case Returned = 'returned';
}
