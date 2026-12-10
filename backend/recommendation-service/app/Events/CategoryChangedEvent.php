<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Enums\EventType;

final readonly class CategoryChangedEvent
{
    public function __construct(
        public string $eventId,
        public string $type,
        public int $categoryId,
        public int $storeId,
        public ?int $parentId,
        public string $name,
        public bool $deleted,
        public int $version,
    ) {}

    public static function fromEnvelope(EventType $type, EventEnvelopeDto $envelope, bool $deleted): self
    {
        $parentId = $envelope->payload['parentId'] ?? null;

        return new self(
            $envelope->requiredEventId(),
            $type->value,
            $envelope->integer('id'),
            $envelope->integer('storeId'),
            $parentId === null ? null : (int) $parentId,
            $deleted ? '' : $envelope->text('name'),
            $deleted,
            $envelope->sequence(),
        );
    }
}
