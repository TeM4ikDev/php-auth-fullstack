<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\ActsAsStoreAdmin;
use Tests\RealDatabaseTestCase;

final class AuthErrorsTest extends RealDatabaseTestCase
{
    use ActsAsStoreAdmin;

    #[Test]
    public function a_request_without_a_token_is_unauthorized(): void
    {
        $this->getJson('/api/catalog/admin/stores')
            ->assertStatus(401)
            ->assertExactJson(['error' => 'Authentication required.']);
    }

    #[Test]
    public function a_broken_or_refresh_token_is_unauthorized(): void
    {
        $this->withToken('not-a-token')->getJson('/api/catalog/admin/stores')
            ->assertStatus(401)
            ->assertExactJson(['error' => 'Invalid or expired token.']);

        $this->withToken($this->issueToken(['typ' => 'refresh']))->getJson('/api/catalog/admin/stores')
            ->assertStatus(401)
            ->assertExactJson(['error' => 'Invalid or expired token.']);
    }

    #[Test]
    public function a_revoked_token_is_unauthorized(): void
    {
        $token = $this->issueToken(['jti' => 'revoked-jti']);
        $this->app->make(TokenBlacklistRepositoryInterface::class)->revoke('revoked-jti');

        $this->withToken($token)->getJson('/api/catalog/admin/stores')
            ->assertStatus(401)
            ->assertExactJson(['error' => 'This token has been revoked.']);
    }

    #[Test]
    public function a_customer_is_forbidden(): void
    {
        $this->withToken($this->issueToken(['role' => 'CUSTOMER']))->getJson('/api/catalog/admin/stores')
            ->assertStatus(403)
            ->assertExactJson(['error' => 'Insufficient permissions.']);
    }

    #[Test]
    public function an_admin_without_catalog_access_is_forbidden(): void
    {
        $this->withToken($this->issueToken(['sub' => 999]))->getJson('/api/catalog/admin/stores')
            ->assertStatus(403)
            ->assertExactJson(['error' => 'This account has no catalog admin access.']);
    }

    #[Test]
    public function an_admin_cannot_work_with_a_foreign_store(): void
    {
        $this->actAsAdminOfNewStore();
        $foreign = $this->createStore();

        $this->getJson("/api/catalog/admin/categories?storeId={$foreign}")
            ->assertStatus(403)
            ->assertExactJson(['error' => 'You do not have access to this store.']);
    }

    #[Test]
    public function a_validation_error_lists_the_fields(): void
    {
        $this->actAsSuperadmin();

        $this->postJson('/api/catalog/admin/stores', ['name' => 'Only a name'])
            ->assertStatus(422)
            ->assertJsonStructure(['error', 'errors' => ['slug', 'currency']]);
    }
}
