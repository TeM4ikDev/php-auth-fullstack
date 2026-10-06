<?php

declare(strict_types=1);

namespace App\Http\Requests\Attribute;

use App\Dto\Attribute\AttributeDto;
use Illuminate\Foundation\Http\FormRequest;

final class CreateAttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:string,number,bool,enum'],
            'options' => ['sometimes', 'array'],
            'options.*' => ['string', 'max:255'],
        ];
    }

    public function toDto(): AttributeDto
    {
        return new AttributeDto(
            code: $this->validated('code'),
            name: $this->validated('name'),
            type: $this->validated('type'),
            options: (array) $this->input('options', []),
        );
    }
}
