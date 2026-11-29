<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\AttributeCodeTakenException;
use App\Models\Attribute;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class AttributeErrorsTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storeId = $this->actAsAdminOfNewStore();
    }

    #[Test]
    public function a_taken_code_is_a_conflict_and_is_not_logged_as_a_failure(): void
    {
        Exceptions::fake();
        $this->createAttribute('material');

        $this->postJson($this->url(), ['code' => 'material', 'name' => 'Material', 'type' => 'string'])
            ->assertStatus(409)
            ->assertExactJson(['error' => 'Attribute code "material" is already taken in this store.']);

        Exceptions::assertNotReported(AttributeCodeTakenException::class);
    }

    #[Test]
    public function a_free_code_creates_the_attribute(): void
    {
        $this->postJson($this->url(), ['code' => 'material', 'name' => 'Material', 'type' => 'string'])->assertStatus(201);

        self::assertSame(1, Attribute::query()->where('store_id', $this->storeId)->count());
    }

    #[Test]
    public function updating_a_missing_attribute_is_not_found(): void
    {
        $this->patchJson($this->url(999999), ['name' => 'Other'])
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Attribute not found.']);
    }

    #[Test]
    public function deleting_a_missing_attribute_is_not_found(): void
    {
        $this->deleteJson($this->url(999999))
            ->assertStatus(404)
            ->assertExactJson(['error' => 'Attribute not found.']);
    }

    #[Test]
    public function an_existing_attribute_can_be_renamed_and_deleted(): void
    {
        $id = $this->createAttribute('material');

        $this->patchJson($this->url($id), ['name' => 'Fabric'])->assertOk()->assertJsonPath('data.name', 'Fabric');
        $this->deleteJson($this->url($id))->assertStatus(204);

        self::assertNull(Attribute::query()->find($id));
    }

    private function createAttribute(string $code): int
    {
        return Attribute::create(['store_id' => $this->storeId, 'code' => $code, 'name' => 'Material', 'type' => 'string'])->id;
    }

    private function url(?int $id = null): string
    {
        $path = $id === null ? '/api/catalog/admin/attributes' : "/api/catalog/admin/attributes/{$id}";

        return "{$path}?storeId={$this->storeId}";
    }
}
