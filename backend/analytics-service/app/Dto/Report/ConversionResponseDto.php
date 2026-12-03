<?php

declare(strict_types=1);

namespace App\Dto\Report;

final readonly class ConversionResponseDto
{
    public function __construct(
        public ?float $createdToPaid,
        public ?float $paidToCompleted,
        public ?float $createdToCompleted,
        public ?float $createdToCancelled,
    ) {}
}
