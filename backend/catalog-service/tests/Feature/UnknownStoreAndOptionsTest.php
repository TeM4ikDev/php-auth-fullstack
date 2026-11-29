<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class UnknownStoreAndOptionsTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    private const MISSING_STORE = 999999;

    #[Test]
    public function a_category_or_attribute_cannot_be_created_in_a_missing_store(): void
    {
        $this->actAsSuperadmin();
        $query = '?storeId='.self::MISSING_STORE;

        $this->postJson("/api/catalog/admin/categories{$query}", ['name' => 'C', 'slug' => 'c'])
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Store not found.']);

        $this->postJson("/api/catalog/admin/attributes{$query}", ['code' => 'brand', 'name' => 'Brand', 'type' => 'string'])
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Store not found.']);
    }

    #[Test]
    public function repeated_attribute_options_are_a_validation_error(): void
    {
        $storeId = $this->actAsAdminOfNewStore();

        $this->postJson("/api/catalog/admin/attributes?storeId={$storeId}", [
            'code' => 'color',
            'name' => 'Color',
            'type' => 'enum',
            'options' => ['Red', 'Red'],
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['options.0']]);
    }
}
