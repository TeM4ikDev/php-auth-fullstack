<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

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

    /** @return array<string, mixed> */
    public function attributeValues(): array
    {
        return (array) $this->input('attributeValues', []);
    }
}
