<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Application\Dto\ProductFilter;
use Illuminate\Foundation\Http\FormRequest;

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

    public function toFilter(int $storeId): ProductFilter
    {
        $perPage = min((int) ($this->input('perPage') ?? self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE);

        return new ProductFilter(
            storeId: $storeId,
            categoryId: $this->filled('categoryId') ? (int) $this->input('categoryId') : null,
            status: $this->input('status'),
            page: (int) ($this->input('page') ?? 1),
            perPage: max(1, $perPage),
        );
    }
}
