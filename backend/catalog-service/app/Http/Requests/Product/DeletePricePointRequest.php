<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\DeletePricePointDto;
use App\Http\Requests\StoreScopedRequest;

final class DeletePricePointRequest extends StoreScopedRequest
{
    public function rules(): array
    {
        return [];
    }

    public function toDto(): DeletePricePointDto
    {
        return new DeletePricePointDto(
            storeId: $this->storeId(),
            productId: (int) $this->route('id'),
            pointId: (int) $this->route('pointId'),
        );
    }
}
