<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductSort: string
{
    case Oldest = 'oldest';
    case Newest = 'newest';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case Name = 'name';
}
