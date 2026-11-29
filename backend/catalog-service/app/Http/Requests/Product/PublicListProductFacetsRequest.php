<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductFacetsFilterDto;
use App\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;

final class PublicListProductFacetsRequest extends FormRequest
{
    private const MAX_CATEGORIES = 50;

    private const PUBLIC_STATUS = ProductStatus::Active->value;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'storeId' => ['required', 'integer', 'min:1'],
            'categoryIds' => ['sometimes', 'array', 'max:'.self::MAX_CATEGORIES],
            'categoryIds.*' => ['integer', 'min:1'],
        ];
    }

    public function toDto(): ProductFacetsFilterDto
    {
        $categoryIds = array_values(array_unique(array_map(intval(...), (array) $this->validated('categoryIds', []))));
        sort($categoryIds);

        return new ProductFacetsFilterDto(
            storeId: (int) $this->validated('storeId'),
            categoryIds: $categoryIds,
            status: self::PUBLIC_STATUS,
        );
    }
}
