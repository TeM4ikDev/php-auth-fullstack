<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Dto\Attribute\AttributeDto;
use App\Dto\Attribute\AttributeResponseDto;
use App\Models\Attribute;
use App\Repositories\Interfaces\AttributeRepositoryInterface;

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

    public function existsCode(int $storeId, string $code): bool
    {
        return Attribute::query()->where('store_id', $storeId)->where('code', $code)->exists();
    }

    public function create(AttributeDto $data): AttributeResponseDto
    {
        $attribute = Attribute::create([
            'store_id' => $data->storeId,
            'code' => $data->code,
            'name' => $data->name,
            'type' => $data->type,
        ]);

        foreach ($data->options as $position => $value) {
            $attribute->options()->create(['value' => $value, 'position' => $position]);
        }

        return AttributeResponseDto::fromModel($attribute->load('options'));
    }

    public function update(int $id, AttributeDto $data): ?AttributeResponseDto
    {
        $attribute = Attribute::query()->where('store_id', $data->storeId)->where('id', $id)->first();

        if ($attribute === null) {
            return null;
        }

        $attribute->update(['name' => $data->name]);

        return AttributeResponseDto::fromModel($attribute->load('options'));
    }

    public function delete(int $storeId, int $id): bool
    {
        $attribute = Attribute::query()->where('store_id', $storeId)->where('id', $id)->first();

        return $attribute !== null && (bool) $attribute->delete();
    }
}
