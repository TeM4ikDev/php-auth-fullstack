<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class ScoredProductResponseDto
{
    public function __construct(
        public ProductCardResponseDto $card,
        public string $content,
        public float $score,
    ) {}

    public function withCard(ProductCardResponseDto $card): self
    {
        return new self($card, $this->content, $this->score);
    }
}
