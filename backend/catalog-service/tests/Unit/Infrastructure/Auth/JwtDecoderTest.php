<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Auth;

use App\Domain\Auth\TokenType;
use App\Domain\Auth\UserRole;
use App\Infrastructure\Auth\Exception\InvalidTokenException;
use App\Infrastructure\Auth\JwtDecoder;
use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class JwtDecoderTest extends TestCase
{
    // firebase/php-jwt требует ключ не короче 32 байт для HS256
    private const SECRET = 'test-secret-at-least-32-bytes-long!!';

    private JwtDecoder $decoder;

    protected function setUp(): void
    {
        $this->decoder = new JwtDecoder(self::SECRET, 'HS256');
    }

    #[Test]
    public function it_decodes_a_valid_access_token_issued_the_same_way_auth_service_does(): void
    {
        $token = $this->issue(['typ' => 'access']);

        $payload = $this->decoder->decode($token);

        self::assertSame(42, $payload->userId);
        self::assertSame('artem@example.com', $payload->email);
        self::assertSame(UserRole::Admin, $payload->role);
        self::assertSame(TokenType::Access, $payload->type);
    }

    #[Test]
    public function it_decodes_a_refresh_token_without_rejecting_it_itself(): void
    {
        $payload = $this->decoder->decode($this->issue(['typ' => 'refresh']));

        self::assertSame(TokenType::Refresh, $payload->type);
    }

    #[Test]
    public function it_rejects_a_token_signed_with_a_foreign_secret(): void
    {
        $this->expectException(InvalidTokenException::class);

        $foreign = new JwtDecoder('a-completely-different-secret-32-bytes!', 'HS256');
        $foreign->decode($this->issue(['typ' => 'access']));
    }

    #[Test]
    public function it_rejects_an_expired_token(): void
    {
        $this->expectException(InvalidTokenException::class);

        $this->decoder->decode($this->issue(['typ' => 'access'], expiresAt: time() - 10));
    }

    #[Test]
    public function it_rejects_a_malformed_token(): void
    {
        $this->expectException(InvalidTokenException::class);

        $this->decoder->decode('not-a-jwt');
    }

    #[Test]
    public function it_rejects_a_token_missing_required_claims(): void
    {
        $this->expectException(InvalidTokenException::class);

        $token = JWT::encode(['sub' => 1], self::SECRET, 'HS256');
        $this->decoder->decode($token);
    }

    private function issue(array $overrides, ?int $expiresAt = null): string
    {
        $issuedAt = time();

        $claims = array_merge([
            'sub' => 42,
            'email' => 'artem@example.com',
            'role' => 'ADMIN',
            'sid' => 'session-1',
            'jti' => bin2hex(random_bytes(8)),
            'iat' => $issuedAt,
            'exp' => $expiresAt ?? $issuedAt + 900,
        ], $overrides);

        return JWT::encode($claims, self::SECRET, 'HS256');
    }
}
