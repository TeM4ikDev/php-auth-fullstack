<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductDto;
use App\Http\Requests\StoreScopedRequest;

final class CreateProductRequest extends StoreScopedRequest
{
    public function rules(): array
    {
        return [
            'categoryId' => ['required', 'integer', 'min:1'],
            'sku' => ['required', 'string', 'max:64'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'priceMinor' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'attributeValues' => ['sometimes', 'array'],
        ];
    }

    public function toDto(): ProductDto
    {
        return new ProductDto(
            storeId: $this->storeId(),
            categoryId: (int) $this->validated('categoryId'),
            sku: $this->validated('sku'),
            slug: $this->validated('slug'),
            name: $this->validated('name'),
            description: $this->input('description'),
            priceMinor: (int) $this->validated('priceMinor'),
            currency: $this->validated('currency'),
            attributeValues: (array) $this->input('attributeValues', []),
        );
    }
}
