<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Dto\Chat\InterpretedQueryDto;
use App\Dto\Conversation\MessageDto;
use App\Dto\Llm\LlmMessageDto;
use App\Dto\Llm\LlmRequestDto;
use App\Enums\MessageRole;
use App\Exceptions\LlmUnavailableException;
use App\Services\Llm\LlmClientInterface;
use Psr\Log\LoggerInterface;

final class QueryInterpreter
{
    private const MAX_TOKENS = 400;

    private const MINOR_UNITS = 100;

    private const DEFAULT_HISTORY_DAYS = 90;

    private const MAX_HISTORY_DAYS = 730;

    public function __construct(
        private readonly LlmClientInterface $llm,
        private readonly LoggerInterface $logger,
        private readonly string $systemPrompt,
    ) {}

    public function interpret(string $message, array $history): InterpretedQueryDto
    {
        $messages = [new LlmMessageDto(MessageRole::System, $this->systemPrompt)];

        foreach ($history as $earlier) {
            assert($earlier instanceof MessageDto);
            $messages[] = new LlmMessageDto($earlier->role, $earlier->content);
        }

        $messages[] = new LlmMessageDto(MessageRole::User, $message);

        try {
            $data = $this->llm->completeJson(new LlmRequestDto($messages, self::MAX_TOKENS));
        } catch (LlmUnavailableException $e) {
            $this->logger->warning($e->getMessage());

            return new InterpretedQueryDto(true, $message, null, null, null, true);
        }

        $query = trim((string) ($data['searchQuery'] ?? ''));
        $reply = trim((string) ($data['reply'] ?? ''));
        $isProductRequest = ($data['isProductRequest'] ?? true) !== false || $reply === '';

        return new InterpretedQueryDto(
            $isProductRequest,
            $query === '' ? $message : $query,
            $this->toMinor($data['minPrice'] ?? null),
            $this->toMinor($data['maxPrice'] ?? null),
            $isProductRequest ? null : $reply,
            false,
            ($data['wantsPriceHistory'] ?? false) === true ? $this->historyDays($data['periodDays'] ?? null) : null,
            ($data['aboutShownProducts'] ?? false) === true,
        );
    }

    private function historyDays(mixed $days): int
    {
        return is_numeric($days) && $days >= 1 ? min((int) $days, self::MAX_HISTORY_DAYS) : self::DEFAULT_HISTORY_DAYS;
    }

    private function toMinor(mixed $price): ?int
    {
        return is_numeric($price) && $price >= 0 ? (int) round($price * self::MINOR_UNITS) : null;
    }
}
