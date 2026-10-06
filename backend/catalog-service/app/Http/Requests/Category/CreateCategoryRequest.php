<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use App\Dto\Category\CategoryDto;
use Illuminate\Foundation\Http\FormRequest;

final class CreateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parentId' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toDto(): CategoryDto
    {
        $parentId = $this->input('parentId');

        return new CategoryDto(
            parentId: $parentId === null ? null : (int) $parentId,
            name: $this->validated('name'),
            slug: $this->validated('slug'),
            position: (int) $this->input('position', 0),
        );
    }
}
