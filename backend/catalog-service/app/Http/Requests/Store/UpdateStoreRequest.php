<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Dto\Store\StoreDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ];
    }

    public function toDto(): StoreDto
    {
        return new StoreDto(name: $this->validated('name'), status: $this->validated('status'));
    }
}
