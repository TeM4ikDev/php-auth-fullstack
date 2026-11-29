<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\PaginatedResponseDto;
use App\Dto\Product\ProductDto;
use App\Dto\Product\ProductFiltersDto;
use App\Dto\Product\ProductResponseDto;
use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\CategoryAttribute;
use App\Models\CategoryClosure;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\Stock;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Services\Product\AttributeValueValidator;
use App\Services\Stock\StockMath;

final class ProductRepository implements ProductRepositoryInterface
{
    private const EAGER = ['attributeValues.attribute', 'attributeValues.option', 'images'];

    public function getList(ProductFiltersDto $filters): PaginatedResponseDto
    {
        $query = Product::query()->where('store_id', $filters->storeId);

        if ($filters->status !== null) {
            $query->where('status', $filters->status);
        }

        if ($filters->minPriceMinor !== null) {
            $query->where('price_minor', '>=', $filters->minPriceMinor);
        }

        if ($filters->maxPriceMinor !== null) {
            $query->where('price_minor', '<=', $filters->maxPriceMinor);
        }

        if ($filters->categoryIds !== []) {
            $categoryIds = CategoryClosure::query()->whereIn('ancestor_id', $filters->categoryIds)->pluck('descendant_id')->unique();

            if ($categoryIds->isEmpty()) {
                return PaginatedResponseDto::empty();
            }

            $query->whereIn('category_id', $categoryIds);
        }

        $candidateIds = null;

        if ($filters->attributes !== []) {
            $candidateIds = $this->filterByAttributes($filters->storeId, $filters->attributes);

            if ($candidateIds === []) {
                return PaginatedResponseDto::empty();
            }
        }

        if ($filters->inStock !== null) {
            $candidateIds = $this->filterByStock($filters->storeId, $filters->inStock, $candidateIds);

            if ($candidateIds === []) {
                return PaginatedResponseDto::empty();
            }
        }

        if ($candidateIds !== null) {
            $query->whereIn('id', $candidateIds);
        }

        $paginator = $query->with(self::EAGER)->orderBy('id')->paginate($filters->perPage, ['*'], 'page', $filters->page);

        return PaginatedResponseDto::fromPaginator($paginator, ProductResponseDto::fromModel(...));
    }

    /** @param array<string, string> $attributeFilters @return list<int> */
    private function filterByAttributes(int $storeId, array $attributeFilters): array
    {
        $candidateIds = null;

        foreach ($attributeFilters as $code => $value) {
            $attribute = Attribute::query()->where('store_id', $storeId)->where('code', $code)->first();

            if ($attribute === null) {
                return [];
            }

            $query = ProductAttributeValue::query()->where('attribute_id', $attribute->id);

            if ($attribute->type === 'enum') {
                $option = AttributeOption::query()->where('attribute_id', $attribute->id)->where('value', $value)->first();

                if ($option === null) {
                    return [];
                }

                $query->where('option_id', $option->id);
            } elseif ($attribute->type === 'number') {
                if (!is_numeric($value)) {
                    return [];
                }

                $query->where('value_number', (float) $value);
            } elseif ($attribute->type === 'bool') {
                $query->where('value_bool', in_array(strtolower($value), ['1', 'true', 'yes'], true));
            } else {
                $query->where('value_string', $value);
            }

            $matchingProductIds = $query->pluck('product_id')->map(static fn ($id): int => (int) $id)->all();

            $candidateIds = $candidateIds === null ? $matchingProductIds : array_values(array_intersect($candidateIds, $matchingProductIds));

            if ($candidateIds === []) {
                return [];
            }
        }

        return $candidateIds ?? [];
    }

    /** @param list<int>|null $candidateIds @return list<int> */
    private function filterByStock(int $storeId, bool $wantInStock, ?array $candidateIds): array
    {
        $query = Stock::query()->where('store_id', $storeId);

        if ($candidateIds !== null) {
            $query->whereIn('product_id', $candidateIds);
        }

        $matching = [];

        foreach ($query->get() as $stock) {
            $available = StockMath::available((int) $stock->quantity, (int) $stock->reserved);
            $inStock = $available > 0;

            if ($inStock === $wantInStock) {
                $matching[] = (int) $stock->product_id;
            }
        }

        return $matching;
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

    public function update(int $storeId, int $id, ProductDto $data): ProductResponseDto
    {
        $product = Product::query()->where('store_id', $storeId)->where('id', $id)->first();

        if ($product === null) {
            abort(404, 'Product not found.');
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

        if ($product === null) {
            abort(404, 'Product not found.');
        }

        return (bool) $product->delete();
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

            ProductAttributeValue::create(['product_id' => $productId, 'attribute_id' => $attribute->id, ...$validated]);
        }
    }

    public function getStoreIdsByIds(array $ids): array
    {
        return Product::query()->whereIn('id', $ids)->pluck('store_id', 'id')->map(static fn ($id): int => (int) $id)->all();
    }
}
