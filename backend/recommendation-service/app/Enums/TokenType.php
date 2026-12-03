<?php

declare(strict_types=1);

namespace App\Enums;

enum TokenType: string
{
    case Access = 'access';
    case Refresh = 'refresh';
}
