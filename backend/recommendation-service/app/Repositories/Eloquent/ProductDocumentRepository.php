<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Product\EmbeddedDocumentDto;
use App\Dto\Product\PendingDocumentResponseDto;
use App\Dto\Product\ProductAttributeDto;
use App\Dto\Product\ProductCardResponseDto;
use App\Dto\Product\ProductDocumentDto;
use App\Dto\Product\ProductSearchDto;
use App\Dto\Product\ScoredProductResponseDto;
use App\Dto\Product\StockDto;
use App\Dto\Product\StoredProductResponseDto;
use App\Enums\CatalogStatus;
use App\Models\ProductDocument;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

final class ProductDocumentRepository implements ProductDocumentRepositoryInterface
{
    private const PRODUCT_URL_PREFIX = '/catalog/';

    private const UNKNOWN_STORE = 0;

    public function lockById(int $productId): ?StoredProductResponseDto
    {
        $product = ProductDocument::query()->whereKey($productId)->lockForUpdate()->first();

        return $product === null ? null : new StoredProductResponseDto(
            $product->product_id,
            $product->category_id,
            $product->status,
            $product->product_version,
            $product->stock_version,
            $product->content,
        );
    }

    public function save(ProductDocumentDto $product, string $content): void
    {
        $document = ProductDocument::query()->firstOrNew(['product_id' => $product->productId]);
        $isRewritten = ! $document->exists || $document->content !== $content;

        $document->fill([
            'store_id' => $product->storeId,
            'category_id' => $product->categoryId,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price_minor' => $product->priceMinor,
            'currency' => $product->currency,
            'status' => $product->status,
            'attributes_list' => array_map(static fn (ProductAttributeDto $attribute): array => $attribute->toArray(), $product->attributes),
            'image' => $product->image,
            'product_version' => $product->version,
            'content' => $content,
        ]);

        if ($isRewritten) {
            $document->revision = $document->exists ? $document->revision + 1 : 1;
            $document->pending = true;
        }

        $document->save();
    }

    public function saveStock(StockDto $stock): void
    {
        ProductDocument::query()->insertOrIgnore([
            'product_id' => $stock->productId,
            'store_id' => $stock->storeId,
            'status' => CatalogStatus::Unknown->value,
        ]);

        ProductDocument::query()
            ->whereKey($stock->productId)
            ->where('stock_version', '<', $stock->version)
            ->update(['available' => $stock->available, 'stock_version' => $stock->version]);
    }

    public function markDeleted(int $productId, int $version): void
    {
        ProductDocument::query()->upsert(
            [[
                'product_id' => $productId,
                'store_id' => self::UNKNOWN_STORE,
                'status' => CatalogStatus::Deleted->value,
                'product_version' => $version,
                'pending' => false,
            ]],
            ['product_id'],
            ['status', 'product_version', 'pending'],
        );
    }


    public function markAllPending(): int
    {
        return ProductDocument::query()
            ->whereNotIn('status', [CatalogStatus::Deleted->value, CatalogStatus::Unknown->value])
            ->where('content', '!=', '')
            ->update(['pending' => true]);
    }

    public function getPending(int $limit): array
    {
        return ProductDocument::query()
            ->where('pending', true)
            ->orderBy('product_id')
            ->limit($limit)
            ->get()
            ->map(static fn (ProductDocument $product): PendingDocumentResponseDto => new PendingDocumentResponseDto(
                $product->product_id,
                $product->revision,
                $product->content,
            ))
            ->all();
    }

    public function saveEmbedding(EmbeddedDocumentDto $document): void
    {
        ProductDocument::query()
            ->whereKey($document->productId)
            ->where('revision', $document->revision)
            ->update(['embedding' => $this->toVector($document->embedding), 'pending' => false]);
    }

    public function search(ProductSearchDto $search): array
    {
        $vector = $this->toVector($search->embedding);
        $filters = $search->filters;

        return ProductDocument::query()
            ->select('product_documents.*')
            ->selectRaw('1 - (embedding <=> ?::vector) AS score', [$vector])
            ->join('stores', 'stores.store_id', '=', 'product_documents.store_id')
            ->where('stores.status', CatalogStatus::Active->value)
            ->where('product_documents.store_id', $search->storeId)
            ->where('product_documents.status', CatalogStatus::Active->value)
            ->whereNotNull('embedding')
            ->when($filters->inStockOnly, static fn (Builder $query) => $query->where('available', '>', 0))
            ->when($filters->minPriceMinor !== null, static fn (Builder $query) => $query->where('price_minor', '>=', $filters->minPriceMinor))
            ->when($filters->maxPriceMinor !== null, static fn (Builder $query) => $query->where('price_minor', '<=', $filters->maxPriceMinor))
            ->orderByRaw('embedding <=> ?::vector', [$vector])
            ->limit($search->limit)
            ->get()
            ->map(fn (ProductDocument $product): ScoredProductResponseDto => new ScoredProductResponseDto(
                $this->toCard($product),
                $product->content,
                (float) $product->getAttribute('score'),
            ))
            ->all();
    }

    public function getByIds(int $storeId, array $productIds): array
    {
        $products = ProductDocument::query()
            ->whereKey($productIds)
            ->where('store_id', $storeId)
            ->where('status', CatalogStatus::Active->value)
            ->get()
            ->keyBy('product_id');
        $found = [];

        foreach ($productIds as $id) {
            $product = $products->get($id);

            if ($product instanceof ProductDocument) {
                $found[] = new ScoredProductResponseDto($this->toCard($product), $product->content, 1.0);
            }
        }

        return $found;
    }

    public function countIndexed(): int
    {
        return ProductDocument::query()->where('status', CatalogStatus::Active->value)->whereNotNull('embedding')->count();
    }

    public function countPending(): int
    {
        return ProductDocument::query()->where('pending', true)->count();
    }

    private function toCard(ProductDocument $product): ProductCardResponseDto
    {
        return new ProductCardResponseDto(
            $product->product_id,
            $product->name,
            $product->slug,
            self::PRODUCT_URL_PREFIX.$product->slug,
            $product->price_minor,
            $product->currency,
            $product->image,
            $product->available > 0,
        );
    }

    private function toVector(array $embedding): string
    {
        return json_encode($embedding, JSON_THROW_ON_ERROR);
    }
}
