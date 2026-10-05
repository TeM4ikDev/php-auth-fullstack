<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use App\Domain\Auth\TokenPayload;
use App\Http\Exception\UnauthenticatedException;
use App\Http\Middleware\AuthenticateJwt;
use App\Infrastructure\Auth\Exception\InvalidTokenException;
use App\Infrastructure\Auth\Exception\TokenRevokedException;
use App\Infrastructure\Auth\JwtDecoder;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Doubles\InMemoryTokenBlacklist;

final class AuthenticateJwtTest extends TestCase
{
    private const SECRET = 'test-secret-at-least-32-bytes-long!!';

    private JwtDecoder $decoder;

    private InMemoryTokenBlacklist $blacklist;

    private AuthenticateJwt $middleware;

    protected function setUp(): void
    {
        $this->decoder = new JwtDecoder(self::SECRET, 'HS256');
        $this->blacklist = new InMemoryTokenBlacklist();
        $this->middleware = new AuthenticateJwt($this->decoder, $this->blacklist);
    }

    #[Test]
    public function it_lets_a_valid_access_token_through_and_attaches_the_payload(): void
    {
        $request = $this->requestWithToken($this->issue('access', 'jti-1'));

        $response = $this->middleware->handle($request, function (Request $r) {
            $payload = $r->attributes->get('tokenPayload');
            self::assertInstanceOf(TokenPayload::class, $payload);
            self::assertSame(42, $payload->userId);

            return new JsonResponse(['ok' => true]);
        });

        self::assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function it_rejects_a_missing_token(): void
    {
        $this->expectException(UnauthenticatedException::class);

        $this->middleware->handle(Request::create('/api/catalog/admin/stores'), fn (Request $r) => response());
    }

    #[Test]
    public function it_rejects_a_refresh_token(): void
    {
        $this->expectException(InvalidTokenException::class);

        $request = $this->requestWithToken($this->issue('refresh', 'jti-2'));
        $this->middleware->handle($request, fn (Request $r) => response());
    }

    #[Test]
    public function it_rejects_a_revoked_access_token(): void
    {
        $this->blacklist->revoke('jti-3');

        $this->expectException(TokenRevokedException::class);

        $request = $this->requestWithToken($this->issue('access', 'jti-3'));
        $this->middleware->handle($request, fn (Request $r) => response());
    }

    private function requestWithToken(string $token): Request
    {
        $request = Request::create('/api/catalog/admin/stores');
        $request->headers->set('Authorization', 'Bearer ' . $token);

        return $request;
    }

    private function issue(string $type, string $jti): string
    {
        $issuedAt = time();

        return JWT::encode([
            'sub' => 42,
            'email' => 'artem@example.com',
            'role' => 'ADMIN',
            'sid' => 'session-1',
            'jti' => $jti,
            'typ' => $type,
            'iat' => $issuedAt,
            'exp' => $issuedAt + 900,
        ], self::SECRET, 'HS256');
    }
}
