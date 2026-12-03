<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use Firebase\JWT\JWT;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AccessTest extends TestCase
{
    #[Test]
    public function the_chat_needs_a_token_and_reindexing_needs_an_administrator(): void
    {
        config()->set('cache.default', 'array');
        $this->mock(TokenBlacklistRepositoryInterface::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('isRevoked')->andReturnFalse();
        });

        $this->postJson('/api/recommendations/chat', ['message' => 'sofa'])->assertUnauthorized();

        $token = JWT::encode([
            'sub' => 1,
            'email' => 'customer@example.com',
            'role' => UserRole::Customer->value,
            'jti' => 'token-id',
            'sid' => 'session-id',
            'typ' => 'access',
            'exp' => time() + 600,
        ], (string) config('jwt.secret'), 'HS256');

        $this->withToken($token)->postJson('/api/recommendations/reindex')->assertForbidden();
        $this->withToken($token)->postJson('/api/recommendations/chat', ['message' => str_repeat('a', 501)])
            ->assertUnprocessable()
            ->assertJsonStructure(['error', 'errors' => ['message']]);
    }
}
