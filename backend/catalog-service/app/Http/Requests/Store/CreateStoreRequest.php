<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Dto\Store\StoreDto;
use Illuminate\Foundation\Http\FormRequest;

final class CreateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
        ];
    }

    public function toDto(): StoreDto
    {
        return new StoreDto(
            name: $this->validated('name'),
            slug: $this->validated('slug'),
            currency: $this->validated('currency'),
        );
    }
}
