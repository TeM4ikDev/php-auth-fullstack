<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Attribute\AttributeDto;
use App\Dto\Attribute\AttributeResponseDto;
use App\Models\Attribute;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class AttributeRepository implements AttributeRepositoryInterface
{
    public function getList(int $storeId): array
    {
        return Attribute::query()
            ->where('store_id', $storeId)
            ->orderBy('name')
            ->with('options')
            ->get()
            ->map(AttributeResponseDto::fromModel(...))
            ->all();
    }

    public function getById(int $storeId, int $id): ?AttributeResponseDto
    {
        $attribute = Attribute::query()->where('store_id', $storeId)->where('id', $id)->with('options')->first();

        return $attribute !== null ? AttributeResponseDto::fromModel($attribute) : null;
    }

    public function create(int $storeId, AttributeDto $data): AttributeResponseDto
    {
        if (Attribute::query()->where('store_id', $storeId)->where('code', $data->code)->exists()) {
            abort(409, sprintf('Attribute code "%s" is already taken in this store.', $data->code));
        }

        return DB::transaction(function () use ($storeId, $data): AttributeResponseDto {
            $attribute = Attribute::create([...$data->toArray(), 'store_id' => $storeId]);

            foreach ($data->options as $position => $value) {
                $attribute->options()->create(['value' => $value, 'position' => $position]);
            }

            return AttributeResponseDto::fromModel($attribute->load('options'));
        });
    }

    public function update(int $storeId, int $id, AttributeDto $data): AttributeResponseDto
    {
        $attribute = Attribute::query()->where('store_id', $storeId)->where('id', $id)->first();

        if ($attribute === null) {
            abort(404, 'Attribute not found.');
        }

        $attribute->update(['name' => $data->name]);

        return AttributeResponseDto::fromModel($attribute->load('options'));
    }

    public function delete(int $storeId, int $id): bool
    {
        $attribute = Attribute::query()->where('store_id', $storeId)->where('id', $id)->first();

        if ($attribute === null) {
            abort(404, 'Attribute not found.');
        }

        // attribute_options/category_attributes/product_attribute_values удаляются каскадом по FK.
        return (bool) $attribute->delete();
    }
}
