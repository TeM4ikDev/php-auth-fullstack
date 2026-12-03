<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Dto\Llm\LlmConfigDto;
use App\Dto\Llm\LlmMessageDto;
use App\Dto\Llm\LlmRequestDto;
use App\Exceptions\LlmUnavailableException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Throwable;

final class DeepSeekLlmClient implements LlmClientInterface
{
    private const TOO_MANY_REQUESTS = 429;

    public function __construct(
        private readonly Factory $http,
        private readonly LlmConfigDto $config,
    ) {}

    public function completeJson(LlmRequestDto $request): array
    {
        $response = $this->send($request);
        $content = $response->json('choices.0.message.content');

        if (! is_string($content)) {
            throw new LlmUnavailableException('the response has no content');
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : throw new LlmUnavailableException('the response is not a JSON object');
    }

    private function send(LlmRequestDto $request): Response
    {
        $body = [
            'model' => $this->config->model,
            'messages' => array_map(static fn (LlmMessageDto $message): array => $message->toArray(), $request->messages),
            'max_tokens' => $request->maxTokens,
            'reasoning_effort' => $this->config->reasoningEffort,
            'response_format' => ['type' => 'json_object'],
        ];
        $reason = 'no attempt was made';

        foreach ([0, ...$this->config->retryDelaysMs] as $delayMs) {
            usleep($delayMs * 1000);

            try {
                $response = $this->http
                    ->withToken($this->config->apiKey)
                    ->timeout($this->config->timeoutSeconds)
                    ->post($this->config->url, $body);
            } catch (Throwable $e) {
                $reason = $e->getMessage();

                continue;
            }

            if ($response->successful()) {
                return $response;
            }

            $reason = "status {$response->status()}";

            if ($response->status() !== self::TOO_MANY_REQUESTS && ! $response->serverError()) {
                break;
            }
        }

        throw new LlmUnavailableException($reason);
    }
}
