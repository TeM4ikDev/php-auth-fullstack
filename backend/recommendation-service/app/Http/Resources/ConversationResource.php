<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Dto\Conversation\HistoryResponseDto;
use App\Dto\Conversation\MessageDto;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $history = $this->resource;
        assert($history instanceof HistoryResponseDto);

        return [
            'conversationId' => $history->conversation->id,
            'storeId' => $history->conversation->storeId,
            'expiresAt' => $history->conversation->expiresAt->format(DateTimeInterface::ATOM),
            'messages' => array_map(
                static fn (MessageDto $message): array => [
                    'role' => $message->role->value,
                    'content' => $message->content,
                    'productIds' => $message->productIds,
                ],
                $history->messages,
            ),
        ];
    }
}
