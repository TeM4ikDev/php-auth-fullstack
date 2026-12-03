<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Dto\Chat\AnswerRequestDto;
use App\Dto\Chat\ComposedAnswerDto;
use App\Dto\Conversation\MessageDto;
use App\Dto\Llm\LlmMessageDto;
use App\Dto\Llm\LlmRequestDto;
use App\Dto\Product\ScoredProductResponseDto;
use App\Enums\MessageRole;
use App\Exceptions\LlmUnavailableException;
use App\Services\Llm\LlmClientInterface;
use Psr\Log\LoggerInterface;

final class AnswerComposer
{
    public const NOTHING_FOUND = 'I did not find a matching product. Try to describe it differently or change the budget.';

    public const FOUND_WITHOUT_EXPLANATION = 'Here is what I found in the catalog.';

    private const MAX_TOKENS = 900;

    private const MAX_SUGGESTIONS = 2;

    private const MAX_SUGGESTION_LENGTH = 60;

    private const MINOR_UNITS = 100;

    public function __construct(
        private readonly LlmClientInterface $llm,
        private readonly LoggerInterface $logger,
        private readonly string $systemPrompt,
    ) {}

    public function compose(AnswerRequestDto $input): ComposedAnswerDto
    {
        $candidates = $input->candidates;
        $limit = $input->limit;

        $request = new LlmRequestDto([
            new LlmMessageDto(MessageRole::System, $this->systemPrompt),
            new LlmMessageDto(MessageRole::User, json_encode([
                'message' => $input->message,
                'wanted' => $input->wanted,
                'earlier' => array_map(
                    static fn (MessageDto $message): array => ['role' => $message->role->value, 'content' => $message->content],
                    $input->earlier,
                ),
                'limit' => $limit,
                'priceHistoryRequested' => $input->priceHistoryRequested,
                'candidates' => array_map($this->describe(...), $candidates),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
        ], self::MAX_TOKENS);

        try {
            $data = $this->llm->completeJson($request);
        } catch (LlmUnavailableException $e) {
            $this->logger->warning($e->getMessage());

            return $this->fallback($candidates, $limit);
        }

        $answer = trim((string) ($data['answer'] ?? ''));

        if ($answer === '') {
            return $this->fallback($candidates, $limit);
        }

        $cards = [];

        foreach ($candidates as $candidate) {
            $cards[$candidate->card->id] = $candidate->card;
        }

        $chosen = [];

        foreach ((array) ($data['productIds'] ?? []) as $id) {
            if (is_numeric($id) && isset($cards[(int) $id])) {
                $chosen[(int) $id] = $cards[(int) $id];
            }
        }

        return new ComposedAnswerDto(
            $answer,
            array_slice(array_values($chosen), 0, $limit),
            false,
            $this->suggestions($data['suggestions'] ?? null),
        );
    }

    private function suggestions(mixed $raw): array
    {
        $texts = array_map(
            static fn (mixed $text): string => is_string($text) ? trim($text) : '',
            is_array($raw) ? $raw : [],
        );
        $usable = array_filter(
            $texts,
            static fn (string $text): bool => $text !== '' && mb_strlen($text) <= self::MAX_SUGGESTION_LENGTH,
        );

        return array_slice(array_values(array_unique($usable)), 0, self::MAX_SUGGESTIONS);
    }

    private function describe(ScoredProductResponseDto $candidate): array
    {
        $trend = $candidate->card->priceTrend;

        return [
            'id' => $candidate->card->id,
            'price' => $candidate->card->priceMinor / self::MINOR_UNITS,
            'currency' => $candidate->card->currency,
            'description' => $candidate->content,
        ] + ($trend === null ? [] : ['priceHistory' => [
            'periodDays' => $trend->days,
            'priceAtStart' => $trend->startPriceMinor / self::MINOR_UNITS,
            'priceNow' => $trend->currentPriceMinor / self::MINOR_UNITS,
            'lowest' => $trend->minPriceMinor / self::MINOR_UNITS,
            'highest' => $trend->maxPriceMinor / self::MINOR_UNITS,
            'changePercent' => $trend->changePercent,
            'numberOfChanges' => $trend->changes,
            'lastChangedOn' => $trend->lastChangedAt,
        ]]);
    }

    private function fallback(array $candidates, int $limit): ComposedAnswerDto
    {
        $cards = array_map(static fn (ScoredProductResponseDto $candidate) => $candidate->card, array_slice($candidates, 0, $limit));

        return new ComposedAnswerDto($cards === [] ? self::NOTHING_FOUND : self::FOUND_WITHOUT_EXPLANATION, $cards, true);
    }
}
