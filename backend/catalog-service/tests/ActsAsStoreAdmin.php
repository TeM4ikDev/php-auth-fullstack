<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Store;
use App\Models\StoreUser;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use Firebase\JWT\JWT;
use Tests\Doubles\InMemoryTokenBlacklist;

trait ActsAsStoreAdmin
{
    private function createStore(): int
    {
        return Store::create(['name' => 'Store', 'slug' => 'store-'.bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
    }

    private function actAsAdminOfNewStore(): int
    {
        $storeId = $this->createStore();
        StoreUser::create(['user_id' => 1, 'store_id' => $storeId, 'role' => 'STORE_ADMIN']);
        $this->withToken($this->issueToken(['sub' => 1]));

        return $storeId;
    }

    private function actAsSuperadmin(): void
    {
        StoreUser::create(['user_id' => 2, 'store_id' => null, 'role' => 'SUPERADMIN']);
        $this->withToken($this->issueToken(['sub' => 2]));
    }

    private function issueToken(array $claims = []): string
    {
        $this->app->instance(TokenBlacklistRepositoryInterface::class, new InMemoryTokenBlacklist);

        return JWT::encode($claims + [
            'sub' => 1,
            'email' => 'admin@example.com',
            'role' => 'ADMIN',
            'sid' => 'session-1',
            'jti' => bin2hex(random_bytes(8)),
            'typ' => 'access',
            'iat' => time(),
            'exp' => time() + 900,
        ], (string) config('jwt.secret'), 'HS256');
    }
}
