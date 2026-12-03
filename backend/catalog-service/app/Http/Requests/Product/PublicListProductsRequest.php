<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductFiltersDto;
use App\Enums\ProductStatus;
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
            'categoryIds' => ['sometimes', 'array', 'max:'.self::MAX_CATEGORIES],
            'categoryIds.*' => ['integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    public function toDto(): ProductFiltersDto
    {
        return new ProductFiltersDto(
            storeId: (int) $this->validated('storeId'),
            categoryIds: $this->categoryIds(),
            status: ProductStatus::Active->value,
            page: (int) ($this->validated('page') ?? 1),
            perPage: (int) ($this->validated('perPage') ?? self::DEFAULT_PER_PAGE),
        );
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
}
