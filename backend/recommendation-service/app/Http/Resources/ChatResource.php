<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Dto\Chat\ChatResponseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ChatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $chat = $this->resource;
        assert($chat instanceof ChatResponseDto);

        return [
            'conversationId' => $chat->conversationId,
            'storeId' => $chat->storeId,
            'answer' => $chat->answer,
            'extractedFilters' => $chat->filters,
            'products' => $chat->products,
            'degraded' => $chat->degraded,
            'suggestions' => $chat->suggestions,
        ];
    }
}
