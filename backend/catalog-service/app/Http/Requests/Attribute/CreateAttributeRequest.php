<?php

declare(strict_types=1);

namespace App\Http\Requests\Attribute;

use App\Dto\Attribute\AttributeDto;
use App\Enums\AttributeType;
use App\Http\Requests\StoreScopedRequest;
use Illuminate\Validation\Rule;

final class CreateAttributeRequest extends StoreScopedRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::enum(AttributeType::class)],
            'options' => ['sometimes', 'array'],
            'options.*' => ['string', 'max:255', 'distinct'],
        ];
    }

    public function toDto(): AttributeDto
    {
        return new AttributeDto(
            storeId: $this->storeId(),
            code: $this->validated('code'),
            name: $this->validated('name'),
            type: $this->validated('type'),
            options: (array) $this->input('options', []),
        );
    }
}
