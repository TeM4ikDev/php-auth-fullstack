<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Stock\SetStockDto;
use App\Http\Requests\StoreScopedRequest;

final class SetStockRequest extends StoreScopedRequest
{
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:0'],
        ];
    }

    public function toDto(): SetStockDto
    {
        return new SetStockDto(
            storeId: $this->storeId(),
            productId: (int) $this->route('id'),
            quantity: (int) $this->validated('quantity'),
        );
    }
}
