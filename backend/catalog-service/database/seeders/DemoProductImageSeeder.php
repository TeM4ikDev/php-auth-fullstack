<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Dto\Product\UploadProductImageDto;
use App\Models\Product;
use App\Services\Product\UploadProductImageService;
use Database\Seeders\Demo\DemoProduct;
use Database\Seeders\Demo\DemoProductSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;

final class DemoProductImageSeeder extends Seeder
{
    private const EXTENSION = 'webp';

    private const MIME = 'image/webp';

    private const TIMEOUT_SECONDS = 30;

    private const ATTEMPTS = 3;

    private const RETRY_DELAY_MS = 500;

    private const CHUNK_SIZE = 100;

    private array $downloads = [];

    public function run(UploadProductImageService $upload, DemoProductSource $source): void
    {
        $demoProducts = $source->products()->keyBy('sku');

        $products = Product::query()
            ->whereHas('store', static fn (Builder $store) => $store->where('slug', DemoCatalogSeeder::STORE_SLUG))
            ->whereIn('sku', $demoProducts->keys())
            ->with('images');

        $progress = $this->command?->getOutput();
        $progress?->progressStart($products->count());

        $products->chunkById(self::CHUNK_SIZE, function (Collection $chunk) use ($demoProducts, $upload, $progress): void {
            foreach ($chunk as $product) {
                $this->uploadMissing($product, $demoProducts->get($product->sku), $upload);
                $progress?->progressAdvance();
            }
        });

        $progress?->progressFinish();
    }

    private function uploadMissing(Product $product, DemoProduct $demo, UploadProductImageService $upload): void
    {
        $uploaded = $product->images->pluck('original_name');

        foreach ($demo->images as $index => $url) {
            $fileName = sprintf('%s-%d.%s', $product->sku, $index + 1, self::EXTENSION);

            if ($uploaded->contains($fileName)) {
                continue;
            }

            $contents = $this->download($url);

            if ($contents === null) {
                continue;
            }

            $upload->execute(new UploadProductImageDto(
                storeId: $product->store_id,
                productId: $product->id,
                originalName: $fileName,
                extension: self::EXTENSION,
                mime: self::MIME,
                contents: $contents,
            ));
        }
    }

    private function download(string $url): ?string
    {
        if (array_key_exists($url, $this->downloads)) {
            return $this->downloads[$url];
        }

        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->retry(self::ATTEMPTS, self::RETRY_DELAY_MS, throw: false)
            ->get($url);

        if (! $response->successful() || $response->header('Content-Type') !== self::MIME) {
            $this->command?->warn("Skipped {$url}: HTTP {$response->status()}");

            return $this->downloads[$url] = null;
        }

        return $this->downloads[$url] = $response->body();
    }
}
