<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Support\Facades\Storage;

final class ProductImageStorage implements ProductImageStorageInterface
{
    private const DISK = 'media';

    public function put(string $objectKey, string $contents, string $mime): void
    {
        Storage::disk(self::DISK)->put($objectKey, $contents, ['visibility' => 'public', 'mimetype' => $mime]);
    }

    public function delete(array $objectKeys): void
    {
        Storage::disk(self::DISK)->delete($objectKeys);
    }
}
