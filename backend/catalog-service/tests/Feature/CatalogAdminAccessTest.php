<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Auth\TokenBlacklistInterface;
use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;
use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\Test;
use Tests\Doubles\InMemoryCatalogRepository;
use Tests\Doubles\InMemoryTokenBlacklist;
use Tests\TestCase;

/**
 * HTTP-уровень (middleware + роутинг + контроллеры) проверяется без реальной инфраструктуры —
 * CatalogRepositoryInterface и TokenBlacklistInterface подменены in-memory дублёрами из этапа 5/2.
 * Бизнес-логика сервисов уже покрыта юнит-тестами с тем же дублёром.
 */
final class CatalogAdminAccessTest extends TestCase
{
    private const SECRET = 'test-secret-not-used-in-production';

    private InMemoryCatalogRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new InMemoryCatalogRepository();
        $this->app->instance(CatalogRepositoryInterface::class, $this->repository);
        $this->app->instance(TokenBlacklistInterface::class, new InMemoryTokenBlacklist());

        $this->repository->insert(Entity::Store, [
            'id' => 1, 'name' => 'Store One', 'slug' => 'store-one', 'currency' => 'USD', 'status' => 'active',
        ]);
        $this->repository->insert(Entity::Store, [
            'id' => 2, 'name' => 'Store Two', 'slug' => 'store-two', 'currency' => 'USD', 'status' => 'active',
        ]);
    }

    #[Test]
    public function it_rejects_a_request_without_a_token(): void
    {
        $this->getJson('/api/catalog/admin/stores')->assertStatus(401);
    }

    #[Test]
    public function it_rejects_a_customer_role(): void
    {
        $token = $this->issueToken(1, 'CUSTOMER');

        $this->authenticatedAs($token)->getJson('/api/catalog/admin/stores')->assertStatus(403);
    }

    #[Test]
    public function a_store_admin_cannot_touch_a_store_outside_their_scope(): void
    {
        $this->grantStoreAdmin(userId: 1, storeId: 1);
        $token = $this->issueToken(1, 'ADMIN');

        $this->authenticatedAs($token)
            ->getJson('/api/catalog/admin/categories?storeId=2')
            ->assertStatus(403);
    }

    #[Test]
    public function a_store_admin_can_access_their_own_store(): void
    {
        $this->grantStoreAdmin(userId: 1, storeId: 1);
        $token = $this->issueToken(1, 'ADMIN');

        $this->authenticatedAs($token)
            ->getJson('/api/catalog/admin/categories?storeId=1')
            ->assertStatus(200)
            ->assertJson(['data' => []]);
    }

    #[Test]
    public function a_superadmin_can_access_any_store(): void
    {
        $this->grantSuperadmin(userId: 1);
        $token = $this->issueToken(1, 'ADMIN');

        $this->authenticatedAs($token)
            ->getJson('/api/catalog/admin/categories?storeId=2')
            ->assertStatus(200);
    }

    #[Test]
    public function it_returns_our_error_contract_on_invalid_body(): void
    {
        $this->grantSuperadmin(userId: 1);
        $token = $this->issueToken(1, 'ADMIN');

        $response = $this->authenticatedAs($token)
            ->postJson('/api/catalog/admin/stores', ['name' => 'Missing slug and currency']);

        $response->assertStatus(422);
        self::assertArrayHasKey('error', $response->json());
        self::assertArrayNotHasKey('errors', $response->json());
    }

    #[Test]
    public function product_listing_returns_the_data_total_shape(): void
    {
        $this->grantSuperadmin(userId: 1);
        $token = $this->issueToken(1, 'ADMIN');

        $response = $this->authenticatedAs($token)->getJson('/api/catalog/admin/products?storeId=1');

        $response->assertStatus(200)->assertJsonStructure(['data', 'total']);
    }

    private function grantSuperadmin(int $userId): void
    {
        $this->repository->insert(Entity::StoreUser, ['user_id' => $userId, 'store_id' => null, 'role' => 'SUPERADMIN']);
    }

    private function grantStoreAdmin(int $userId, int $storeId): void
    {
        $this->repository->insert(Entity::StoreUser, ['user_id' => $userId, 'store_id' => $storeId, 'role' => 'STORE_ADMIN']);
    }

    private function issueToken(int $userId, string $role): string
    {
        $issuedAt = time();

        return JWT::encode([
            'sub' => $userId,
            'email' => 'admin@example.com',
            'role' => $role,
            'sid' => 'session-1',
            'jti' => bin2hex(random_bytes(8)),
            'typ' => 'access',
            'iat' => $issuedAt,
            'exp' => $issuedAt + 900,
        ], self::SECRET, 'HS256');
    }

    private function authenticatedAs(string $token): self
    {
        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }
}
