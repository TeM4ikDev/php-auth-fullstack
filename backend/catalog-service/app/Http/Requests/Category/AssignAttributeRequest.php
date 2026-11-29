<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use App\Dto\Category\AssignAttributeDto;
use App\Http\Requests\StoreScopedRequest;

final class AssignAttributeRequest extends StoreScopedRequest
{
    public function rules(): array
    {
        return [
            'attributeId' => ['required', 'integer', 'min:1'],
            'isRequired' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toDto(): AssignAttributeDto
    {
        return new AssignAttributeDto(
            storeId: $this->storeId(),
            categoryId: (int) $this->route('id'),
            attributeId: (int) $this->validated('attributeId'),
            isRequired: $this->boolean('isRequired'),
            position: (int) $this->input('position', 0),
        );
    }
}
