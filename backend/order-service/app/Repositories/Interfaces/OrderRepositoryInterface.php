<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Order\NewOrderDto;
use App\Dto\Order\OrderFiltersDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\PaginatedResponseDto;
use App\Dto\Payment\PaymentIntentDto;
use App\Enums\CloseReason;
use App\Enums\OrderStatus;
use DateTimeInterface;

interface OrderRepositoryInterface
{
    public function create(NewOrderDto $data): OrderResponseDto;

    public function getById(string $id): ?OrderResponseDto;

    public function lockById(string $id): ?OrderResponseDto;

    public function lockByPaymentIntentId(string $paymentIntentId): ?OrderResponseDto;

    public function findByIdempotencyKey(int $userId, string $key): ?OrderResponseDto;

    public function getList(OrderFiltersDto $filters): PaginatedResponseDto;

    public function setStatus(string $id, OrderStatus $status): void;

    public function close(string $id, OrderStatus $status, CloseReason $reason): void;

    public function markStockReserved(string $id, DateTimeInterface $paymentExpiresAt): void;

    public function startPayment(string $id, PaymentIntentDto $intent): void;

    public function setFailureReason(string $id, string $reason): void;

    public function getOverduePaymentIds(int $limit): array;

    public function getUnansweredIds(DateTimeInterface $createdBefore, int $limit): array;

    public function setTrackingNumber(string $id, string $trackingNumber): void;

    public function markRefundPending(string $id): void;

    public function markRefunded(string $id): void;

    public function getPendingRefundIds(int $limit): array;

    public function getDueDeliveryIds(DateTimeInterface $idleSince, int $limit): array;
}
