<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class ProductDocumentDto
{
    public function __construct(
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

    public static function fromEnvelope(EventEnvelopeDto $envelope): self
    {
        $payload = $envelope->payload;
        $image = $payload['images'][0] ?? null;
        $attributes = [];

        foreach ((array) ($payload['filterableAttributes'] ?? []) as $attribute) {
            if (isset($attribute['name'], $attribute['value'])) {
                $attributes[] = new ProductAttributeDto((string) $attribute['name'], (string) $attribute['value']);
            }
        }

        return new self(
            productId: $envelope->integer('id'),
            storeId: $envelope->integer('storeId'),
            categoryId: isset($payload['categoryId']) ? (int) $payload['categoryId'] : null,
            name: $envelope->text('name'),
            slug: $envelope->text('slug'),
            description: (string) ($payload['description'] ?? ''),
            priceMinor: $envelope->integer('priceMinor'),
            currency: $envelope->text('currency'),
            status: $envelope->text('status'),
            attributes: $attributes,
            image: is_string($image) ? $image : null,
            version: $envelope->sequence(),
        );
    }
}
