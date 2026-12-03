<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\EditPricePointDto;
use App\Http\Requests\StoreScopedRequest;

final class EditPricePointRequest extends StoreScopedRequest
{
    private const MAX_PRICE_MINOR = 2147483647;

    public function rules(): array
    {
        return [
            'priceMinor' => ['required', 'integer', 'min:0', 'max:'.self::MAX_PRICE_MINOR],
        ];
    }

    public function toDto(): EditPricePointDto
    {
        return new EditPricePointDto(
            storeId: $this->storeId(),
            productId: (int) $this->route('id'),
            pointId: (int) $this->route('pointId'),
            priceMinor: (int) $this->validated('priceMinor'),
        );
    }
}
