<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Dto\Chat\AnswerRequestDto;
use App\Dto\Chat\ChatFiltersDto;
use App\Dto\Chat\ChatLimitsDto;
use App\Dto\Chat\ChatRequestDto;
use App\Dto\Chat\ChatResponseDto;
use App\Dto\Chat\ComposedAnswerDto;
use App\Dto\Chat\ExtractedFiltersResponseDto;
use App\Dto\Chat\InterpretedQueryDto;
use App\Dto\Conversation\ConversationResponseDto;
use App\Dto\Conversation\MessageDto;
use App\Dto\Product\ProductCardResponseDto;
use App\Dto\Product\ProductSearchDto;
use App\Dto\Product\ScoredProductResponseDto;
use App\Enums\MessageRole;
use App\Services\Price\PriceTrendService;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\ConversationRepositoryInterface;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;
use App\Services\Conversation\ConversationService;
use App\Services\Embedding\EmbeddingClientInterface;
use DateTimeImmutable;

final class ChatService
{
    public function __construct(
        private readonly ConversationService $conversations,
        private readonly ConversationRepositoryInterface $history,
        private readonly QueryInterpreter $interpreter,
        private readonly AnswerComposer $composer,
        private readonly EmbeddingClientInterface $embeddings,
        private readonly ProductDocumentRepositoryInterface $products,
        private readonly PriceTrendService $priceTrends,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly ChatLimitsDto $limits,
    ) {}

    public function execute(ChatRequestDto $request): ChatResponseDto
    {
        $conversation = $this->conversations->resume($request);
        $earlier = $this->history->messages($conversation->id, $this->limits->historyLimit);
        $query = $this->interpreter->interpret($request->message, $earlier);
        $filters = new ChatFiltersDto(
            $request->filters->minPriceMinor ?? $query->minPriceMinor,
            $request->filters->maxPriceMinor ?? $query->maxPriceMinor,
            $request->filters->inStockOnly,
        );
        $answer = $query->isProductRequest
            ? $this->recommend($request, $conversation, $query, $filters, $earlier)
            : new ComposedAnswerDto((string) $query->reply, [], false);

        $this->remember($conversation->id, $request->message, $answer);

        return new ChatResponseDto(
            $conversation->id,
            $conversation->storeId,
            $answer->answer,
            new ExtractedFiltersResponseDto(
                $query->isProductRequest ? $query->searchQuery : null,
                $filters->minPriceMinor,
                $filters->maxPriceMinor,
                $filters->inStockOnly,
            ),
            $answer->products,
            $query->degraded || $answer->degraded,
            $query->degraded ? [] : $answer->suggestions,
        );
    }

    private function recommend(
        ChatRequestDto $request,
        ConversationResponseDto $conversation,
        InterpretedQueryDto $query,
        ChatFiltersDto $filters,
        array $earlier,
    ): ComposedAnswerDto {
        $shownIds = $this->shownProductIds($earlier);
        $candidates = $query->aboutShownProducts && $shownIds !== []
            ? $this->products->getByIds($conversation->storeId, $shownIds)
            : $this->search($conversation, $query, $filters);

        if ($candidates === [] && $query->degraded) {
            return new ComposedAnswerDto(AnswerComposer::NOTHING_FOUND, [], true);
        }

        if ($query->priceHistoryDays !== null) {
            $candidates = $this->priceTrends->attach(
                $conversation->storeId,
                array_slice($candidates, 0, $request->limit),
                $query->priceHistoryDays,
            );
        }

        return $this->composer->compose(new AnswerRequestDto(
            $request->message,
            $query->searchQuery,
            $candidates,
            $request->limit,
            $query->priceHistoryDays !== null,
            $earlier,
        ));
    }

    private function search(ConversationResponseDto $conversation, InterpretedQueryDto $query, ChatFiltersDto $filters): array
    {
        $found = $this->products->search(new ProductSearchDto(
            $conversation->storeId,
            $this->embeddings->embedQuery($query->searchQuery),
            $filters,
            $this->limits->candidates,
        ));

        return array_values(array_filter(
            $found,
            fn (ScoredProductResponseDto $product): bool => $product->score >= $this->limits->relevanceThreshold,
        ));
    }

    private function shownProductIds(array $earlier): array
    {
        foreach (array_reverse($earlier) as $message) {
            assert($message instanceof MessageDto);

            if ($message->productIds !== []) {
                return $message->productIds;
            }
        }

        return [];
    }

    private function remember(string $conversationId, string $message, ComposedAnswerDto $answer): void
    {
        $productIds = array_map(static fn (ProductCardResponseDto $card): int => $card->id, $answer->products);

        $this->transactionManager->transaction(function () use ($conversationId, $message, $answer, $productIds): void {
            $this->history->addMessage($conversationId, new MessageDto(MessageRole::User, $message, []));
            $this->history->addMessage($conversationId, new MessageDto(MessageRole::Assistant, $answer->answer, $productIds));
            $this->history->touch($conversationId, new DateTimeImmutable);
        });
    }
}
