<?php

declare(strict_types=1);

namespace App\Enums;

enum EventType: string
{
    case OrderCreated = 'order.created';
    case OrderPaid = 'order.paid';
    case OrderConfirmed = 'order.confirmed';
    case OrderShipped = 'order.shipped';
    case OrderCompleted = 'order.completed';
    case OrderCancelled = 'order.cancelled';
    case OrderPaymentFailed = 'order.payment_failed';
    case StockReleaseRequested = 'stock.release_requested';
    case StockReturnRequested = 'stock.return_requested';
    case OrderRefunded = 'order.refunded';
    case ProductCreated = 'product.created';
    case ProductUpdated = 'product.updated';
    case ProductDeleted = 'product.deleted';
    case StockReserved = 'stock.reserved';
    case StockReservationFailed = 'stock.reservation_failed';
    case StockCommitFailed = 'stock.commit_failed';
    case StoreUpdated = 'store.updated';
}
