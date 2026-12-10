<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Enums\EventType;

final readonly class ProductChangedEvent
{
    public function __construct(
        public string $eventId,
        public string $type,
        public int $productId,
        public int $storeId,
        public ?int $categoryId,
        public string $name,
        public string $slug,
        public string $description,
        public int $priceMinor,
        public string $currency,
        public string $status,
        public array $attributes,
        public ?string $image,
        public int $version,
    ) {}

    public static function fromEnvelope(EventType $type, EventEnvelopeDto $envelope): self
    {
        $payload = $envelope->payload;
        $image = $payload['images'][0] ?? null;
        $attributes = [];

        foreach ((array) ($payload['filterableAttributes'] ?? []) as $attribute) {
            if (isset($attribute['name'], $attribute['value'])) {
                $attributes[] = ['name' => (string) $attribute['name'], 'value' => (string) $attribute['value']];
            }
        }

        return new self(
            $envelope->requiredEventId(),
            $type->value,
            $envelope->integer('id'),
            $envelope->integer('storeId'),
            isset($payload['categoryId']) ? (int) $payload['categoryId'] : null,
            $envelope->text('name'),
            $envelope->text('slug'),
            (string) ($payload['description'] ?? ''),
            $envelope->integer('priceMinor'),
            $envelope->text('currency'),
            $envelope->text('status'),
            $attributes,
            is_string($image) ? $image : null,
            $envelope->sequence(),
        );
    }
}
