<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\PaginatedResponseDto;
use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductFiltersDto;
use App\Dto\Product\ProductResponseDto;
use App\Enums\ProductSort;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\Stock;
use App\Repositories\Eloquent\ProductFilters\AttributeFilter;
use App\Repositories\Eloquent\ProductFilters\CategoryFilter;
use App\Repositories\Eloquent\ProductFilters\PriceFilter;
use App\Repositories\Eloquent\ProductFilters\ProductQuery;
use App\Repositories\Eloquent\ProductFilters\SearchFilter;
use App\Repositories\Eloquent\ProductFilters\StatusFilter;
use App\Repositories\Eloquent\ProductFilters\StockFilter;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pipeline\Pipeline;

final class ProductRepository implements ProductRepositoryInterface
{
    private const EAGER = ['attributeValues.attribute', 'attributeValues.option', 'images'];

    private const FILTERS = [
        StatusFilter::class,
        PriceFilter::class,
        CategoryFilter::class,
        SearchFilter::class,
        StockFilter::class,
        AttributeFilter::class,
    ];

    public function __construct(private readonly Pipeline $pipeline) {}

    public function getList(ProductFiltersDto $filters): PaginatedResponseDto
    {
        $query = new ProductQuery(Product::query()->where('store_id', $filters->storeId), $filters);

        $this->pipeline->send($query)->through(self::FILTERS)->thenReturn();

        $paginator = $this->applySort($query->builder, $filters->sort)
            ->with(self::EAGER)
            ->paginate($filters->perPage, ['*'], 'page', $filters->page);

        return PaginatedResponseDto::fromPaginator($paginator, ProductResponseDto::fromModel(...));
    }

    private function applySort(Builder $query, ProductSort $sort): Builder
    {
        return match ($sort) {
            ProductSort::Oldest => $query->orderBy('id'),
            ProductSort::Newest => $query->orderByDesc('id'),
            ProductSort::PriceAsc => $query->orderBy('price_minor')->orderBy('id'),
            ProductSort::PriceDesc => $query->orderByDesc('price_minor')->orderBy('id'),
            ProductSort::Name => $query->orderBy('name')->orderBy('id'),
        };
    }

    public function getById(int $storeId, int $id): ?ProductResponseDto
    {
        $product = Product::query()->where('store_id', $storeId)->where('id', $id)->with(self::EAGER)->first();

        return $product !== null ? ProductResponseDto::fromModel($product) : null;
    }

    public function getByIdOrSlug(int $storeId, string $idOrSlug): ?ProductResponseDto
    {
        $field = ctype_digit($idOrSlug) ? 'id' : 'slug';
        $value = $field === 'id' ? (int) $idOrSlug : $idOrSlug;

        $product = Product::query()->where('store_id', $storeId)->where($field, $value)->with(self::EAGER)->first();

        return $product !== null ? ProductResponseDto::fromModel($product) : null;
    }

    public function existsSku(int $storeId, string $sku): bool
    {
        return Product::query()->where('store_id', $storeId)->where('sku', $sku)->exists();
    }

    public function existsSlug(int $storeId, string $slug): bool
    {
        return Product::query()->where('store_id', $storeId)->where('slug', $slug)->exists();
    }

    public function create(ProductDto $data, array $attributeValues): ProductResponseDto
    {
        $product = Product::create([
            'store_id' => $data->storeId,
            'category_id' => $data->categoryId,
            'sku' => $data->sku,
            'slug' => $data->slug,
            'name' => $data->name,
            'description' => $data->description,
            'price_minor' => $data->priceMinor,
            'currency' => $data->currency,
            'status' => ProductStatus::Active->value,
        ]);

        $this->replaceAttributeValues($product->id, $attributeValues);

        Stock::create(['product_id' => $product->id, 'store_id' => $data->storeId, 'quantity' => 0, 'reserved' => 0]);

        return ProductResponseDto::fromModel($product->refresh()->load(self::EAGER));
    }

    public function update(int $id, ProductDto $data, ?array $attributeValues): ?ProductResponseDto
    {
        $product = Product::query()->where('store_id', $data->storeId)->where('id', $id)->first();

        if ($product === null) {
            return null;
        }

        $product->update([
            'name' => $data->name,
            'description' => $data->description,
            'price_minor' => $data->priceMinor,
            'status' => $data->status,
        ]);

        if ($attributeValues !== null) {
            $this->replaceAttributeValues($id, $attributeValues);
        }

        return ProductResponseDto::fromModel($product->refresh()->load(self::EAGER));
    }

    public function updatePrice(int $storeId, int $id, int $priceMinor): ?ProductResponseDto
    {
        $product = Product::query()->where('store_id', $storeId)->where('id', $id)->first();

        if ($product === null) {
            return null;
        }

        $product->update(['price_minor' => $priceMinor]);

        return ProductResponseDto::fromModel($product->refresh()->load(self::EAGER));
    }

    public function softDelete(int $storeId, int $id): bool
    {
        $product = Product::query()->where('store_id', $storeId)->where('id', $id)->first();

        return $product !== null && (bool) $product->delete();
    }

    public function getStoreIdsByIds(array $ids): array
    {
        return Product::query()->whereIn('id', $ids)->pluck('store_id', 'id')->map(static fn ($id): int => (int) $id)->all();
    }

    public function getBatchAfterId(int $afterId, int $limit): array
    {
        return Product::query()
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($limit)
            ->with(self::EAGER)
            ->get()
            ->map(ProductResponseDto::fromModel(...))
            ->all();
    }

    private function replaceAttributeValues(int $productId, array $attributeValues): void
    {
        ProductAttributeValue::query()->where('product_id', $productId)->delete();

        foreach ($attributeValues as $value) {
            $model = (new ProductAttributeValue)->setAttribute('product_id', $productId);

            foreach ($value->toArray() as $column => $columnValue) {
                $model->setAttribute($column, $columnValue);
            }

            $model->save();
        }
    }
}
