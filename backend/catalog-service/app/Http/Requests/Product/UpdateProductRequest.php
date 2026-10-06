<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\ProductDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'priceMinor' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'string', 'in:draft,active,inactive'],
            'attributeValues' => ['sometimes', 'array'],
        ];
    }

    public function toDto(): ProductDto
    {
        return new ProductDto(
            name: $this->validated('name'),
            description: $this->input('description'),
            priceMinor: (int) $this->validated('priceMinor'),
            status: $this->validated('status'),
            attributeValues: (array) $this->input('attributeValues', []),
        );
    }
}
