<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductFiltersDto;
use Illuminate\Foundation\Http\FormRequest;

final class PublicListProductsRequest extends FormRequest
{
    private const DEFAULT_PER_PAGE = 20;

    private const MAX_PER_PAGE = 100;

    private const MAX_CATEGORIES = 50;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'storeId' => ['required', 'integer', 'min:1'],
            'categoryId' => ['sometimes', 'integer', 'min:1'],
            'categoryIds' => ['sometimes', 'array', 'max:' . self::MAX_CATEGORIES],
            'categoryIds.*' => ['integer', 'min:1'],
            'minPrice' => ['sometimes', 'integer', 'min:0'],
            'maxPrice' => ['sometimes', 'integer', 'min:0'],
            'inStock' => ['sometimes', 'boolean'],
            'attr' => ['sometimes', 'array'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:' . self::MAX_PER_PAGE],
        ];
    }

    public function toFilter(): ProductFiltersDto
    {
        $perPage = min((int) ($this->input('perPage') ?? self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE);

        return new ProductFiltersDto(
            storeId: (int) $this->validated('storeId'),
            categoryIds: $this->categoryIds(),
            minPriceMinor: $this->filled('minPrice') ? (int) $this->input('minPrice') : null,
            maxPriceMinor: $this->filled('maxPrice') ? (int) $this->input('maxPrice') : null,
            inStock: $this->has('inStock') ? $this->boolean('inStock') : null,
            attributes: (array) $this->input('attr', []),
            status: 'active',
            page: (int) ($this->input('page') ?? 1),
            perPage: max(1, $perPage),
        );
    }

    /**
     * Sorted and unique, so that the same selection always produces the same cache key.
     *
     * @return list<int>
     */
    private function categoryIds(): array
    {
        $ids = array_map(intval(...), (array) $this->input('categoryIds', []));

        if ($this->filled('categoryId')) {
            $ids[] = (int) $this->input('categoryId');
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }
}
