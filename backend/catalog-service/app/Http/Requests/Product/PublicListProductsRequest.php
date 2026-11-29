<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductFiltersDto;
use App\Enums\ProductSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

final class PublicListProductsRequest extends FormRequest
{
    private const DEFAULT_PER_PAGE = 20;

    private const MAX_PER_PAGE = 100;

    private const MAX_CATEGORIES = 50;

    private const MAX_ATTRIBUTES = 20;

    private const MAX_ATTRIBUTE_VALUES = 50;

    private const MAX_TEXT_LENGTH = 255;

    private const MAX_SEARCH_LENGTH = 100;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'storeId' => ['required', 'integer', 'min:1'],
            'categoryId' => ['sometimes', 'integer', 'min:1'],
            'categoryIds' => ['sometimes', 'array', 'max:'.self::MAX_CATEGORIES],
            'categoryIds.*' => ['integer', 'min:1'],
            'minPrice' => ['sometimes', 'integer', 'min:0'],
            'maxPrice' => ['sometimes', 'integer', 'min:0'],
            'inStock' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'nullable', 'string', 'max:'.self::MAX_SEARCH_LENGTH],
            'sort' => ['sometimes', Rule::enum(ProductSort::class)],
            'attr' => ['sometimes', 'array', 'max:'.self::MAX_ATTRIBUTES],
            'attr.*' => ['array', 'max:'.self::MAX_ATTRIBUTE_VALUES],
            'attr.*.*' => ['string', 'max:'.self::MAX_TEXT_LENGTH],
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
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
            attributes: $this->attributeValues(),
            status: 'active',
            page: (int) ($this->input('page') ?? 1),
            perPage: max(1, $perPage),
            search: $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            sort: $this->enum('sort', ProductSort::class) ?? ProductSort::Oldest,
        );
    }

    protected function prepareForValidation(): void
    {
        $attributes = $this->input('attr');

        if (is_array($attributes)) {
            $this->merge(['attr' => array_map(Arr::wrap(...), $attributes)]);
        }
    }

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

    // Values are sorted so that the same selection always produces the same cache key.
    private function attributeValues(): array
    {
        $attributes = array_filter((array) $this->validated('attr', []), static fn (array $values): bool => $values !== []);
        ksort($attributes);

        return array_map(static function (array $values): array {
            $values = array_values(array_unique($values));
            sort($values);

            return $values;
        }, $attributes);
    }
}
