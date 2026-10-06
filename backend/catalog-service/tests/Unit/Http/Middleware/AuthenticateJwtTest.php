<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use App\Auth\JwtDecoder;
use App\Auth\TokenPayload;
use App\Http\Middleware\AuthenticateJwt;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Doubles\InMemoryTokenBlacklist;
use Tests\TestCase;

final class AuthenticateJwtTest extends TestCase
{
    private const SECRET = 'test-secret-at-least-32-bytes-long!!';

    private JwtDecoder $decoder;

    private InMemoryTokenBlacklist $blacklist;

    private AuthenticateJwt $middleware;

    protected function setUp(): void
    {
        parent::setUp();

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
        $this->assertAbortsWith401(
            fn () => $this->middleware->handle(Request::create('/api/catalog/admin/stores'), fn (Request $r) => response()),
        );
    }

    #[Test]
    public function it_rejects_a_refresh_token(): void
    {
        $request = $this->requestWithToken($this->issue('refresh', 'jti-2'));

        $this->assertAbortsWith401(fn () => $this->middleware->handle($request, fn (Request $r) => response()));
    }

    #[Test]
    public function it_rejects_a_revoked_access_token(): void
    {
        $this->blacklist->revoke('jti-3');
        $request = $this->requestWithToken($this->issue('access', 'jti-3'));

        $this->assertAbortsWith401(fn () => $this->middleware->handle($request, fn (Request $r) => response()));
    }

    private function assertAbortsWith401(callable $callback): void
    {
        try {
            $callback();
            self::fail('Expected a 401 abort.');
        } catch (HttpException $e) {
            self::assertSame(401, $e->getStatusCode());
        }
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
