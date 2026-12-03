<?php

declare(strict_types=1);

namespace App\Dto\Order;

use App\Enums\OrderStage;
use App\Models\OrderHistory;
use DateTimeImmutable;

final readonly class OrderHistoryEntryResponseDto
{
    public function __construct(
        public OrderStage $stage,
        public ?string $note,
        public DateTimeImmutable $occurredAt,
    ) {}

    public static function fromModel(OrderHistory $entry): self
    {
        return new self(OrderStage::from($entry->stage), $entry->note, $entry->occurred_at->toDateTimeImmutable());
    }
}
