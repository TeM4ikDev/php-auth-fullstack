<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use App\Domain\Storage\MediaStorageInterface;
use Illuminate\Contracts\Filesystem\Filesystem;

final class MediaStorage implements MediaStorageInterface
{
    public function __construct(private readonly Filesystem $disk)
    {
    }

    public function put(string $objectKey, string $contents, string $mime): void
    {
        $this->disk->put($objectKey, $contents, ['visibility' => 'public', 'mimetype' => $mime]);
    }

    public function delete(string $objectKey): void
    {
        $this->disk->delete($objectKey);
    }
}
