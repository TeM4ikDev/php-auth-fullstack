<?php

declare(strict_types=1);

namespace App\Application\Dto;

final class ReservationDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $orderId,
        public readonly int $productId,
        public readonly int $storeId,
        public readonly int $quantity,
        public readonly string $status,
        public readonly ?string $expiresAt,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['order_id'],
            (int) $row['product_id'],
            (int) $row['store_id'],
            (int) $row['quantity'],
            (string) $row['status'],
            $row['expires_at'] !== null ? (string) $row['expires_at'] : null,
        );
    }
}
