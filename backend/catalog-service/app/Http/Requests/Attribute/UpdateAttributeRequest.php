<?php

declare(strict_types=1);

namespace App\Http\Requests\Attribute;

use App\Dto\Attribute\AttributeDto;
use App\Http\Requests\StoreScopedRequest;

final class UpdateAttributeRequest extends StoreScopedRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function toDto(): AttributeDto
    {
        return new AttributeDto(storeId: $this->storeId(), name: $this->validated('name'));
    }
}
