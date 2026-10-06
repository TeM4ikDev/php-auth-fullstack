<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Category\CategoryDto;
use App\Dto\Category\CategoryResponseDto;
use App\Models\Category;
use App\Models\CategoryAttribute;
use App\Models\CategoryClosure;
use App\Repositories\Interfaces\CategoryRepositoryInterface;

/**
 * Кэш дерева (Cache::tags) — забота ТОЛЬКО публичного контроллера (Public\ListCategoriesController):
 * админский список всегда должен быть свежим сразу после правок, поэтому сам репозиторий кэш не трогает.
 */
final class CategoryRepository implements CategoryRepositoryInterface
{
    public function getTree(int $storeId): array
    {
        $rows = Category::query()->where('store_id', $storeId)->orderBy('position')->get();
        // 0 — безопасный сентинел для «нет родителя»: id категорий всегда положительны.
        $byParent = $rows->groupBy(static fn (Category $category): int => $category->parent_id ?? 0);

        $attach = function (int $parentKey) use (&$attach, $byParent): array {
            return ($byParent->get($parentKey) ?? collect())
                ->map(fn (Category $category): CategoryResponseDto => CategoryResponseDto::fromModel($category, $attach($category->id)))
                ->values()
                ->all();
        };

        return $attach(0);
    }

    public function getById(int $storeId, int $id): ?CategoryResponseDto
    {
        $category = Category::query()->where('store_id', $storeId)->where('id', $id)->first();

        return $category !== null ? CategoryResponseDto::fromModel($category) : null;
    }

    public function existsSlug(int $storeId, string $slug, ?int $exceptId = null): bool
    {
        $query = Category::query()->where('store_id', $storeId)->where('slug', $slug);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->exists();
    }

    public function create(int $storeId, CategoryDto $data): CategoryResponseDto
    {
        $category = Category::create([
            'store_id' => $storeId,
            'parent_id' => $data->parentId,
            'name' => $data->name,
            'slug' => $data->slug,
            'position' => $data->position,
        ]);

        return CategoryResponseDto::fromModel($category);
    }

    public function update(int $storeId, int $id, CategoryDto $data): CategoryResponseDto
    {
        $category = Category::query()->where('store_id', $storeId)->where('id', $id)->first();

        if ($category === null) {
            abort(404, 'Category not found.');
        }

        $category->update(['name' => $data->name, 'slug' => $data->slug, 'parent_id' => $data->parentId]);

        return CategoryResponseDto::fromModel($category->refresh());
    }

    public function delete(int $storeId, int $id): bool
    {
        $category = Category::query()->where('store_id', $storeId)->where('id', $id)->first();

        if ($category === null) {
            abort(404, 'Category not found.');
        }

        // Удаление каскадом стирает дочерние категории и их closure-строки; FK products.category_id
        // стоит RESTRICT — если у категории или её потомков есть товары, удаление упадёт на уровне БД.
        return (bool) $category->delete();
    }

    public function getAncestry(int $categoryId): array
    {
        return CategoryClosure::query()
            ->where('descendant_id', $categoryId)
            ->get(['ancestor_id', 'depth'])
            ->map(static fn (CategoryClosure $row): array => ['ancestor_id' => (int) $row->ancestor_id, 'depth' => (int) $row->depth])
            ->all();
    }

    public function getSubtreeRelativeDepths(int $categoryId): array
    {
        return CategoryClosure::query()
            ->where('ancestor_id', $categoryId)
            ->get(['descendant_id', 'depth'])
            ->map(static fn (CategoryClosure $row): array => ['descendant_id' => (int) $row->descendant_id, 'depth' => (int) $row->depth])
            ->all();
    }

    public function insertClosureRows(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        CategoryClosure::query()->insert($rows);
    }

    public function deleteExternalClosureRows(array $descendantIds): void
    {
        CategoryClosure::query()
            ->whereIn('descendant_id', $descendantIds)
            ->whereNotIn('ancestor_id', $descendantIds)
            ->delete();
    }

    public function getAttributes(int $categoryId): array
    {
        return CategoryAttribute::query()
            ->where('category_id', $categoryId)
            ->orderBy('position')
            ->with('attribute.options')
            ->get()
            ->map(static function (CategoryAttribute $categoryAttribute): CategoryAttributeResponseDto {
                $attribute = $categoryAttribute->attribute;

                return new CategoryAttributeResponseDto(
                    $attribute->id,
                    $attribute->code,
                    $attribute->name,
                    $attribute->type,
                    $attribute->type === 'enum'
                        ? $attribute->options->map(static fn ($option): array => ['id' => $option->id, 'value' => $option->value])->all()
                        : [],
                    (bool) $categoryAttribute->is_required,
                    (int) $categoryAttribute->position,
                );
            })
            ->all();
    }

    public function assignAttribute(int $categoryId, int $attributeId, bool $isRequired, int $position): void
    {
        CategoryAttribute::query()->updateOrCreate(
            ['category_id' => $categoryId, 'attribute_id' => $attributeId],
            ['is_required' => $isRequired, 'position' => $position],
        );
    }
}
