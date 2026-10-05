<?php

declare(strict_types=1);

namespace App\Domain;

/** Значение — имя таблицы. Один репозиторий работает со всеми (правило №3). */
enum Entity: string
{
    case Store = 'stores';
    case StoreUser = 'store_users';
    case Category = 'categories';
    case CategoryClosure = 'category_closure';
    case Attribute = 'attributes';
    case AttributeOption = 'attribute_options';
    case CategoryAttribute = 'category_attributes';
    case Product = 'products';
    case ProductAttributeValue = 'product_attribute_values';
    case ProductImage = 'product_images';
    case Stock = 'stock';
    case StockReservation = 'stock_reservations';
    case OutboxEvent = 'outbox_events';
    case ProcessedEvent = 'processed_events';
}
