<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Dto\Store\StoreDto;
use App\Enums\StoreStatus;
use App\Http\Requests\CatalogAdminRequest;
use Illuminate\Validation\Rule;

final class UpdateStoreRequest extends CatalogAdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::enum(StoreStatus::class)],
        ];
    }

    public function toDto(): StoreDto
    {
        return new StoreDto(name: $this->validated('name'), status: $this->validated('status'));
    }
}
