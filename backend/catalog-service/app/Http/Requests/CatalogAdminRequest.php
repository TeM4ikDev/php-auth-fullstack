<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Dto\Auth\CatalogActorDto;
use Illuminate\Foundation\Http\FormRequest;

class CatalogAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function actor(): CatalogActorDto
    {
        $actor = $this->attributes->get('catalogActor');
        assert($actor instanceof CatalogActorDto);

        return $actor;
    }
}
