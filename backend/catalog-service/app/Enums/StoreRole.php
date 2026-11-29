<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreRole: string
{
    case Superadmin = 'SUPERADMIN';
    case StoreAdmin = 'STORE_ADMIN';
}
