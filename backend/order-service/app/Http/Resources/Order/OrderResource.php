<?php

declare(strict_types=1);

namespace App\Http\Resources\Order;

use App\Dto\Order\OrderHistoryEntryResponseDto;
use App\Dto\Order\OrderItemResponseDto;
use App\Dto\Order\OrderResponseDto;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $order = $this->resource;
        assert($order instanceof OrderResponseDto);

        return [
            'id' => $order->id,
            'userId' => $order->userId,
            'userEmail' => $order->userEmail,
            'storeId' => $order->storeId,
            'status' => $order->status->value,
            'totalMinor' => $order->totalMinor,
            'currency' => $order->currency,
            'items' => array_map(
                static fn (OrderItemResponseDto $item): array => [
                    'productId' => $item->productId,
                    'name' => $item->name,
                    'priceMinor' => $item->priceMinor,
                    'quantity' => $item->quantity,
                ],
                $order->items,
            ),
            'clientSecret' => $order->clientSecret,
            'paymentExpiresAt' => $order->paymentExpiresAt?->format(DateTimeInterface::ATOM),
            'failureReason' => $order->failureReason,
            'createdAt' => $order->createdAt->format(DateTimeInterface::ATOM),
            'stage' => $order->stage()->value,
            'nextStage' => $order->nextDeliveryStage()?->value,
            'trackingNumber' => $order->trackingNumber,
            'refundStatus' => $order->refundStatus?->value,
            'history' => array_map(
                static fn (OrderHistoryEntryResponseDto $entry): array => [
                    'stage' => $entry->stage->value,
                    'note' => $entry->note,
                    'occurredAt' => $entry->occurredAt->format(DateTimeInterface::ATOM),
                ],
                $order->history,
            ),
        ];
    }
}
