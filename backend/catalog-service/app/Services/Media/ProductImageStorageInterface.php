<?php

declare(strict_types=1);

namespace App\Services\Media;

interface ProductImageStorageInterface
{
    public function put(string $objectKey, string $contents, string $mime): void;

    public function delete(array $objectKeys): void;
}
