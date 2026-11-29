<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\StoreUser;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class StoreCreationTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    private const PAYLOAD = ['name' => 'Second', 'slug' => 'second-store', 'currency' => 'USD'];

    #[Test]
    public function an_admin_can_see_and_manage_the_store_they_created(): void
    {
        $this->actAsAdminOfNewStore();

        $created = $this->postJson('/api/catalog/admin/stores', self::PAYLOAD)->assertStatus(201)->json('data.id');

        self::assertContains($created, array_column($this->getJson('/api/catalog/admin/stores')->json('data'), 'id'));
        $this->getJson("/api/catalog/admin/categories?storeId={$created}")->assertOk();
    }

    #[Test]
    public function a_superadmin_gets_no_extra_membership_for_a_new_store(): void
    {
        $this->actAsSuperadmin();

        $this->postJson('/api/catalog/admin/stores', self::PAYLOAD)->assertStatus(201);

        self::assertSame(1, StoreUser::query()->where('user_id', 2)->count());
    }
}
