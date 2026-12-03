<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\PriceHistoryRequestDto;
use Illuminate\Foundation\Http\FormRequest;

final class PublicPriceHistoryRequest extends FormRequest
{
    private const DEFAULT_DAYS = 90;

    private const MAX_DAYS = 730;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'storeId' => ['required', 'integer', 'min:1'],
            'days' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_DAYS],
        ];
    }

    public function toDto(string $idOrSlug): PriceHistoryRequestDto
    {
        return new PriceHistoryRequestDto(
            (int) $this->validated('storeId'),
            $idOrSlug,
            (int) ($this->validated('days') ?? self::DEFAULT_DAYS),
        );
    }
}
