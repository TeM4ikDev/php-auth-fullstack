<?php

declare(strict_types=1);

namespace App\Domain\Auth;

enum TokenType: string
{
    case Access = 'access';
    case Refresh = 'refresh';
}
