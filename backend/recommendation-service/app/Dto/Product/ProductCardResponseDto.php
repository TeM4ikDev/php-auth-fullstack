<?php

declare(strict_types=1);

namespace App\Dto\Product;

use App\Dto\Price\PriceTrendResponseDto;

final readonly class ProductCardResponseDto
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public string $url,
        public int $priceMinor,
        public string $currency,
        public ?string $image,
        public bool $inStock,
        public ?PriceTrendResponseDto $priceTrend = null,
    ) {}

    public function withPriceTrend(?PriceTrendResponseDto $priceTrend): self
    {
        return new self(
            $this->id,
            $this->name,
            $this->slug,
            $this->url,
            $this->priceMinor,
            $this->currency,
            $this->image,
            $this->inStock,
            $priceTrend,
        );
    }
}
