<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Dto\Product\UploadProductImageDto;
use App\Http\Requests\StoreScopedRequest;

final class UploadProductImageRequest extends StoreScopedRequest
{
    private const MAX_KILOBYTES = 5120;

    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:'.self::MAX_KILOBYTES],
        ];
    }

    public function toDto(): UploadProductImageDto
    {
        $file = $this->validated('image');

        return new UploadProductImageDto(
            storeId: $this->storeId(),
            productId: (int) $this->route('id'),
            originalName: $file->getClientOriginalName(),
            extension: (string) $file->extension(),
            mime: (string) $file->getMimeType(),
            contents: (string) $file->get(),
        );
    }
}
