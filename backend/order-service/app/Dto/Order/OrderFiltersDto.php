<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Enums\OrderStatus;

final readonly class OrderFiltersDto
{
    public function __construct(
        public ?int $userId,
        public ?OrderStatus $status,
        public int $page,
        public int $perPage,
    ) {}

    public function forUser(int $userId): self
    {
        return new self($userId, $this->status, $this->page, $this->perPage);
    }
}
