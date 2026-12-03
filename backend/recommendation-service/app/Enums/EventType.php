<?php

declare(strict_types=1);

namespace App\Enums;

enum EventType: string
{
    case ProductCreated = 'product.created';
    case ProductUpdated = 'product.updated';
    case ProductDeleted = 'product.deleted';
    case StockChanged = 'stock.changed';
    case CategoryCreated = 'category.created';
    case CategoryUpdated = 'category.updated';
    case CategoryDeleted = 'category.deleted';
    case StoreUpdated = 'store.updated';
}
