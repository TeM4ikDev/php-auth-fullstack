<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductDto;
use App\Enums\ProductStatus;
use App\Http\Requests\StoreScopedRequest;
use Illuminate\Validation\Rule;

final class UpdateProductRequest extends StoreScopedRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'priceMinor' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'string', Rule::enum(ProductStatus::class)],
            'attributeValues' => ['sometimes', 'array'],
        ];
    }

    public function toDto(): ProductDto
    {
        return new ProductDto(
            storeId: $this->storeId(),
            name: $this->validated('name'),
            description: $this->input('description'),
            priceMinor: (int) $this->validated('priceMinor'),
            status: $this->validated('status'),
            attributeValues: $this->has('attributeValues') ? (array) $this->input('attributeValues') : null,
            hasDescription: $this->has('description'),
        );
    }
}
