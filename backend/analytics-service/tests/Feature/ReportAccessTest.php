<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Repositories\Interfaces\RegistrationRepositoryInterface;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use Firebase\JWT\JWT;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ReportAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(TokenBlacklistRepositoryInterface::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('isRevoked')->andReturnFalse();
        });
        $this->mock(RegistrationRepositoryInterface::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('countByPeriod')->andReturn([]);
            $mock->shouldReceive('countBefore')->andReturn(0);
        });
    }

    #[Test]
    public function a_request_without_a_token_is_rejected(): void
    {
        $this->getJson('/api/analytics/users')->assertUnauthorized()->assertJsonStructure(['error']);
    }

    #[Test]
    public function a_customer_may_not_read_reports(): void
    {
        $this->withToken($this->token(UserRole::Customer))->getJson('/api/analytics/users')->assertForbidden();
    }

    #[Test]
    #[DataProvider('readers')]
    public function analysts_and_administrators_read_reports(UserRole $role): void
    {
        $this->withToken($this->token($role))
            ->getJson('/api/analytics/users?from=2026-12-01&to=2026-12-02')
            ->assertOk()
            ->assertJsonPath('data.registrations', 0)
            ->assertJsonCount(2, 'data.series');
    }

    public static function readers(): array
    {
        return ['analyst' => [UserRole::Analyst], 'admin' => [UserRole::Admin]];
    }

    private function token(UserRole $role): string
    {
        return JWT::encode([
            'sub' => 1,
            'email' => 'reader@example.com',
            'role' => $role->value,
            'jti' => 'token-id',
            'sid' => 'session-id',
            'typ' => 'access',
            'exp' => time() + 600,
        ], (string) config('jwt.secret'), 'HS256');
    }
}
