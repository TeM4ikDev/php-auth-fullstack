<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\PaginatedResponseDto;
use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductFiltersDto;
use App\Dto\Product\ProductImageResponseDto;
use App\Dto\Product\ProductResponseDto;
use App\Enums\ProductSort;
use App\Models\AttributeOption;
use App\Models\CategoryAttribute;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Models\Stock;
use App\Repositories\Eloquent\ProductFilters\AttributeFilter;
use App\Repositories\Eloquent\ProductFilters\CategoryFilter;
use App\Repositories\Eloquent\ProductFilters\PriceFilter;
use App\Repositories\Eloquent\ProductFilters\ProductQuery;
use App\Repositories\Eloquent\ProductFilters\SearchFilter;
use App\Repositories\Eloquent\ProductFilters\StatusFilter;
use App\Repositories\Eloquent\ProductFilters\StockFilter;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Product\AttributeValueValidator;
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

    public function getImages(int $productId): array
    {
        return ProductImage::query()
            ->where('product_id', $productId)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(ProductImageResponseDto::fromModel(...))
            ->all();
    }

    public function existsSku(int $storeId, string $sku): bool
    {
        return Product::query()->where('store_id', $storeId)->where('sku', $sku)->exists();
    }

    public function existsSlug(int $storeId, string $slug): bool
    {
        return Product::query()->where('store_id', $storeId)->where('slug', $slug)->exists();
    }

    public function create(int $storeId, ProductDto $data): ProductResponseDto
    {
        $product = Product::create([
            'store_id' => $storeId,
            'category_id' => $data->categoryId,
            'sku' => $data->sku,
            'slug' => $data->slug,
            'name' => $data->name,
            'description' => $data->description,
            'price_minor' => $data->priceMinor,
            'currency' => $data->currency,
            'status' => 'active',
        ]);

        $this->syncAttributeValues((int) $data->categoryId, $product->id, $data->attributeValues);

        Stock::create(['product_id' => $product->id, 'store_id' => $storeId, 'quantity' => 0, 'reserved' => 0]);

        return ProductResponseDto::fromModel($product->refresh()->load(self::EAGER));
    }

    public function update(int $storeId, int $id, ProductDto $data): ?ProductResponseDto
    {
        $product = Product::query()->where('store_id', $storeId)->where('id', $id)->first();

        if ($product === null) {
            return null;
        }

        $product->update([
            'name' => $data->name,
            'description' => $data->description,
            'price_minor' => $data->priceMinor,
            'status' => $data->status,
        ]);

        $this->syncAttributeValues($product->category_id, $id, $data->attributeValues);

        return ProductResponseDto::fromModel($product->refresh()->load(self::EAGER));
    }

    public function softDelete(int $storeId, int $id): bool
    {
        $product = Product::query()->where('store_id', $storeId)->where('id', $id)->first();

        return $product !== null && (bool) $product->delete();
    }

    public function syncAttributeValues(int $categoryId, int $productId, array $attributeValues): void
    {
        $categoryAttributes = CategoryAttribute::query()->where('category_id', $categoryId)->with('attribute.options')->get();

        ProductAttributeValue::query()->where('product_id', $productId)->delete();

        if ($categoryAttributes->isEmpty()) {
            return;
        }

        $byCode = $categoryAttributes->keyBy(static fn (CategoryAttribute $categoryAttribute): string => $categoryAttribute->attribute->code);

        AttributeValueValidator::assertRequiredProvided(
            $categoryAttributes->map(static fn (CategoryAttribute $categoryAttribute): array => [
                'code' => $categoryAttribute->attribute->code,
                'is_required' => (bool) $categoryAttribute->is_required,
            ])->all(),
            array_keys($attributeValues),
        );

        foreach ($attributeValues as $code => $value) {
            $categoryAttribute = $byCode->get($code);

            if ($categoryAttribute === null) {
                continue;
            }

            $attribute = $categoryAttribute->attribute;
            $options = $attribute->type === 'enum'
                ? $attribute->options->map(static fn (AttributeOption $option): array => ['id' => $option->id, 'value' => $option->value])->all()
                : [];

            $validated = AttributeValueValidator::validate(
                ['id' => $attribute->id, 'code' => $attribute->code, 'type' => $attribute->type],
                $value,
                $options,
            );

            $attributeValue = (new ProductAttributeValue)
                ->setAttribute('product_id', $productId)
                ->setAttribute('attribute_id', $attribute->id);

            foreach ($validated as $column => $columnValue) {
                $attributeValue->setAttribute($column, $columnValue);
            }

            $attributeValue->save();
        }
    }

    public function getStoreIdsByIds(array $ids): array
    {
        return Product::query()->whereIn('id', $ids)->pluck('store_id', 'id')->map(static fn ($id): int => (int) $id)->all();
    }
}
