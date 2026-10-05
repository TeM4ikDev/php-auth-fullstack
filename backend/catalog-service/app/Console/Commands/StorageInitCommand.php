<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Aws\S3\S3Client;
use Illuminate\Console\Command;
use Throwable;

/** Идемпотентно создаёт бакет для изображений товаров — безопасно гонять при каждом деплое. */
final class StorageInitCommand extends Command
{
    protected $signature = 'catalog:storage-init';

    protected $description = 'Создать бакет S3-совместимого хранилища для изображений товаров';

    public function handle(): int
    {
        $bucket = (string) config('filesystems.disks.media.bucket');

        $client = new S3Client([
            'version' => 'latest',
            'region' => (string) config('filesystems.disks.media.region'),
            'endpoint' => (string) config('filesystems.disks.media.endpoint'),
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => (string) config('filesystems.disks.media.key'),
                'secret' => (string) config('filesystems.disks.media.secret'),
            ],
        ]);

        if ($client->doesBucketExist($bucket)) {
            $this->info("Bucket \"{$bucket}\" already exists.");
        } else {
            $client->createBucket(['Bucket' => $bucket]);
            $this->info("Bucket \"{$bucket}\" created.");
        }

        try {
            $client->putBucketPolicy([
                'Bucket' => $bucket,
                'Policy' => json_encode([
                    'Version' => '2012-10-17',
                    'Statement' => [[
                        'Effect' => 'Allow',
                        'Principal' => '*',
                        'Action' => ['s3:GetObject'],
                        'Resource' => ["arn:aws:s3:::{$bucket}/*"],
                    ]],
                ], JSON_THROW_ON_ERROR),
            ]);
            $this->info('Public-read bucket policy applied.');
        } catch (Throwable $e) {
            // Мок-хранилище может не поддерживать bucket policy — не фатально, объекты всё равно читаются публично.
            $this->warn('Could not set bucket policy: ' . $e->getMessage());
        }

        return self::SUCCESS;
    }
}
