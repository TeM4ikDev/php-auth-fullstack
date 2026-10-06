<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Store;
use App\Models\StoreUser;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\Test;
use Tests\Doubles\InMemoryTokenBlacklist;
use Tests\RealDatabaseTestCase;

/**
 * HTTP-уровень (middleware + роутинг + контроллеры) проверяется через реальные Eloquent-репозитории
 * поверх настоящего Postgres (RealDatabaseTestCase) — только TokenBlacklistRepositoryInterface
 * подменён in-memory дублёром, т.к. ревокация токенов — забота auth-service/Redis, не catalog.
 */
final class CatalogAdminAccessTest extends RealDatabaseTestCase
{
    private const SECRET = 'test-secret-not-used-in-production';

    private int $storeOneId;

    private int $storeTwoId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(TokenBlacklistRepositoryInterface::class, new InMemoryTokenBlacklist());

        $this->storeOneId = Store::create(['name' => 'Store One', 'slug' => 'store-one-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
        $this->storeTwoId = Store::create(['name' => 'Store Two', 'slug' => 'store-two-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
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
        $this->grantStoreAdmin(userId: 1, storeId: $this->storeOneId);
        $token = $this->issueToken(1, 'ADMIN');

        $this->authenticatedAs($token)
            ->getJson("/api/catalog/admin/categories?storeId={$this->storeTwoId}")
            ->assertStatus(403);
    }

    #[Test]
    public function a_store_admin_can_access_their_own_store(): void
    {
        $this->grantStoreAdmin(userId: 1, storeId: $this->storeOneId);
        $token = $this->issueToken(1, 'ADMIN');

        $this->authenticatedAs($token)
            ->getJson("/api/catalog/admin/categories?storeId={$this->storeOneId}")
            ->assertStatus(200)
            ->assertJson(['data' => []]);
    }

    #[Test]
    public function a_superadmin_can_access_any_store(): void
    {
        $this->grantSuperadmin(userId: 1);
        $token = $this->issueToken(1, 'ADMIN');

        $this->authenticatedAs($token)
            ->getJson("/api/catalog/admin/categories?storeId={$this->storeTwoId}")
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

        $response = $this->authenticatedAs($token)->getJson("/api/catalog/admin/products?storeId={$this->storeOneId}");

        $response->assertStatus(200)->assertJsonStructure(['data', 'total']);
    }

    private function grantSuperadmin(int $userId): void
    {
        StoreUser::create(['user_id' => $userId, 'store_id' => null, 'role' => 'SUPERADMIN']);
    }

    private function grantStoreAdmin(int $userId, int $storeId): void
    {
        StoreUser::create(['user_id' => $userId, 'store_id' => $storeId, 'role' => 'STORE_ADMIN']);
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
