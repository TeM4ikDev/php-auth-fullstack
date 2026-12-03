<?php

declare(strict_types=1);

namespace App\Enums;

enum CatalogStatus: string
{
    case Active = 'active';
    case Deleted = 'deleted';
    case Unknown = 'unknown';
}
