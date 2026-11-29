<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductFiltersDto;
use Illuminate\Foundation\Http\FormRequest;

/** Админский список — без ценовых/складских/атрибутивных фильтров, которые есть только у публичного листинга. */
final class ListProductsRequest extends FormRequest
{
    private const DEFAULT_PER_PAGE = 20;

    private const MAX_PER_PAGE = 100;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'categoryId' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'string', 'in:draft,active,inactive'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:' . self::MAX_PER_PAGE],
        ];
    }

    public function toFilter(int $storeId): ProductFiltersDto
    {
        $perPage = min((int) ($this->input('perPage') ?? self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE);

        return new ProductFiltersDto(
            storeId: $storeId,
            categoryIds: $this->filled('categoryId') ? [(int) $this->input('categoryId')] : [],
            status: $this->input('status'),
            page: (int) ($this->input('page') ?? 1),
            perPage: max(1, $perPage),
        );
    }
}
