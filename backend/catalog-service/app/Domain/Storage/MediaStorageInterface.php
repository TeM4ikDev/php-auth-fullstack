<?php

declare(strict_types=1);

namespace App\Domain\Storage;

interface MediaStorageInterface
{
    public function put(string $objectKey, string $contents, string $mime): void;

    public function delete(string $objectKey): void;
}
