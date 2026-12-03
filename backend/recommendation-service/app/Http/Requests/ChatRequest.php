<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Dto\Chat\ChatFiltersDto;
use App\Dto\Chat\ChatRequestDto;

final class ChatRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:'.(int) config('recommendation.message_max_length')],
            'conversationId' => ['sometimes', 'nullable', 'uuid'],
            'storeId' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.(int) config('recommendation.max_limit')],
            'filters' => ['sometimes', 'array'],
            'filters.minPrice' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'filters.maxPrice' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'filters.inStock' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): ChatRequestDto
    {
        return new ChatRequestDto(
            $this->actor()->userId,
            $this->string('message')->trim()->toString(),
            $this->filled('conversationId') ? $this->string('conversationId')->toString() : null,
            $this->filled('storeId') ? $this->integer('storeId') : null,
            new ChatFiltersDto(
                $this->filled('filters.minPrice') ? $this->integer('filters.minPrice') : null,
                $this->filled('filters.maxPrice') ? $this->integer('filters.maxPrice') : null,
                $this->boolean('filters.inStock', true),
            ),
            $this->integer('limit', (int) config('recommendation.default_limit')),
        );
    }
}
