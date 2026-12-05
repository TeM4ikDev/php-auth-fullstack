<?php

declare(strict_types=1);

namespace App\Enums;

enum EventType: string
{
    case ProductCreated = 'product.created';
    case ProductUpdated = 'product.updated';
    case ProductDeleted = 'product.deleted';
    case StockChanged = 'stock.changed';
    case StockReserved = 'stock.reserved';
    case StockReservationFailed = 'stock.reservation_failed';
    case StockCommitFailed = 'stock.commit_failed';
    case OrderCreated = 'order.created';
    case OrderPaid = 'order.paid';
    case StockReleaseRequested = 'stock.release_requested';
    case StockReturnRequested = 'stock.return_requested';
    case CategoryCreated = 'category.created';
    case CategoryUpdated = 'category.updated';
    case CategoryDeleted = 'category.deleted';
    case StoreUpdated = 'store.updated';
}
