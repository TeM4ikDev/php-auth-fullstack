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
        $this->app->instance(TokenBlacklistRepositoryInterface::class, new InMemoryTokenBlacklist);

        $storeId = $this->createStore();
        StoreUser::create(['user_id' => 1, 'store_id' => $storeId, 'role' => 'STORE_ADMIN']);

        $token = JWT::encode([
            'sub' => 1,
            'email' => 'admin@example.com',
            'role' => 'ADMIN',
            'sid' => 'session-1',
            'jti' => bin2hex(random_bytes(8)),
            'typ' => 'access',
            'iat' => time(),
            'exp' => time() + 900,
        ], (string) config('jwt.secret'), 'HS256');

        $this->withHeader('Authorization', 'Bearer '.$token);

        return $storeId;
    }
}
