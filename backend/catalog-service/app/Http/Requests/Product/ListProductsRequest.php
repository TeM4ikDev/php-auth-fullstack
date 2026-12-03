<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductFiltersDto;
use App\Enums\ProductStatus;
use App\Http\Requests\StoreScopedRequest;
use Illuminate\Validation\Rule;

final class ListProductsRequest extends StoreScopedRequest
{
    private const DEFAULT_PER_PAGE = 20;

    private const MAX_PER_PAGE = 100;

    private const MAX_SEARCH_LENGTH = 100;

    public function rules(): array
    {
        return [
            'categoryId' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'string', Rule::enum(ProductStatus::class)],
            'search' => ['sometimes', 'nullable', 'string', 'max:'.self::MAX_SEARCH_LENGTH],
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    public function toDto(): ProductFiltersDto
    {
        $perPage = min((int) ($this->input('perPage') ?? self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE);

        return new ProductFiltersDto(
            storeId: $this->storeId(),
            categoryIds: $this->filled('categoryId') ? [(int) $this->input('categoryId')] : [],
            status: $this->input('status'),
            search: $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            page: (int) ($this->input('page') ?? 1),
            perPage: max(1, $perPage),
        );
    }
}
