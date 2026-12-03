<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Dto\Llm\LlmRequestDto;

interface LlmClientInterface
{
    public function completeJson(LlmRequestDto $request): array;
}
