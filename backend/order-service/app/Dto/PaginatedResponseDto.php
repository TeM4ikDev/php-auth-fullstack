<?php

declare(strict_types=1);

namespace App\Dto;

use Illuminate\Pagination\LengthAwarePaginator;

final class PaginatedResponseDto
{
    public function __construct(
        public readonly array $items,
        public readonly int $total,
    ) {
    }

    public static function fromPaginator(LengthAwarePaginator $paginator, callable $mapper): self
    {
        return new self(array_map($mapper, $paginator->items()), $paginator->total());
    }

    public static function empty(): self
    {
        return new self([], 0);
    }
}
