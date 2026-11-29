<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Config\RequiredSecretsGuard;
use Illuminate\Config\Repository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RequiredSecretsGuardTest extends TestCase
{
    #[Test]
    public function it_passes_when_every_secret_is_set(): void
    {
        $this->expectNotToPerformAssertions();

        (new RequiredSecretsGuard($this->config('secret')))->assertConfigured();
    }

    #[Test]
    public function it_names_the_missing_value(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('jwt.secret');

        (new RequiredSecretsGuard($this->config('')))->assertConfigured();
    }

    private function config(string $jwtSecret): Repository
    {
        return new Repository([
            'jwt' => ['secret' => $jwtSecret],
            'database' => ['connections' => ['pgsql' => ['password' => 'p']]],
            'rabbitmq' => ['user' => 'u', 'password' => 'p'],
            'filesystems' => ['disks' => ['media' => ['key' => 'k', 'secret' => 's']]],
        ]);
    }
}
