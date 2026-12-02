<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Dto\Auth\ActorDto;
use App\Dto\Auth\TokenPayloadDto;
use Illuminate\Foundation\Http\FormRequest;

abstract class AuthenticatedRequest extends FormRequest
{
    public function rules(): array
    {
        return [];
    }

    public function actor(): ActorDto
    {
        $payload = $this->attributes->get('tokenPayload');
        assert($payload instanceof TokenPayloadDto);

        return ActorDto::fromToken($payload);
    }
}
