<?php

declare(strict_types=1);

namespace App\Http\Requests\Attribute;

use App\Dto\Attribute\AttributeDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateAttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function toDto(): AttributeDto
    {
        return new AttributeDto(name: $this->validated('name'));
    }
}
