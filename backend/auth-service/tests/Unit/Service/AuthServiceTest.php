<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use App\Config\AppConfig;
use App\Config\JwtConfig;
use App\Dto\CreateUserDto;
use App\Dto\UserDto;
use App\Enum\UserRole;
use App\Service\Exception\AccountBannedException;
use App\Messaging\EventPublisherInterface;
use App\Repository\RefreshTokenRepositoryInterface;
use App\Repository\SessionRepositoryInterface;
use App\Repository\TokenBlacklistRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Request\LoginRequest;
use App\Request\RegisterRequest;
use App\Service\AuthService;
use App\Service\Exception\InvalidCredentialsException;
use App\Service\Exception\InvalidRefreshTokenException;
use App\Service\JwtService;
use App\Service\MailerInterface;
use App\Service\PasswordService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use App\Dto\AccessTokenDto;
use App\Dto\RefreshTokenDto;
use App\Dto\SessionDto;
use App\Service\AccessTokenRevocationService;
use App\Service\SessionRevocationService;
use Tests\Doubles\InMemoryAccessTokenRepository;
use Tests\Doubles\InMemoryRefreshTokenRepository;
use Tests\Doubles\InMemorySessionRepository;
use Tests\Doubles\ImmediateTransactionManager;
use Tests\Doubles\InMemoryTokenBlacklistRepository;

final class AuthServiceTest extends TestCase
{
    #[Test]
    public function registration_assigns_the_customer_role_and_hashes_the_password(): void
    {
        $password = new PasswordService();
        $users = $this->createMock(UserRepositoryInterface::class);

        $users->expects(self::once())
            ->method('create')
            ->with(self::callback(static function (CreateUserDto $dto) use ($password): bool {
                return $dto->role === UserRole::Customer
                    && $dto->passwordHash !== 'secret123'
                    && $password->verify('secret123', $dto->passwordHash)
                    && $dto->emailVerificationToken !== '';
            }))
            ->willReturn($this->user(verified: false));

        $service = new AuthService(
            $users,
            $password,
            $this->jwt(),
            $this->createStub(MailerInterface::class),
            $this->createStub(EventPublisherInterface::class),
            $this->appConfig(),
            $this->createStub(SessionRepositoryInterface::class),
            $this->createStub(RefreshTokenRepositoryInterface::class),
            $this->createStub(TokenBlacklistRepositoryInterface::class),
            new ImmediateTransactionManager(),
            new InMemoryAccessTokenRepository(),
            new AccessTokenRevocationService(new InMemoryAccessTokenRepository(), new InMemoryTokenBlacklistRepository()),
        );

        $user = $service->register(RegisterRequest::fromArray([
            'name' => 'Artem',
            'email' => 'artem@example.com',
            'password' => 'secret123',
        ])->toDto());

        self::assertSame('artem@example.com', $user->email);
    }

    #[Test]
    public function the_issued_token_carries_the_user_role(): void
    {
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn($this->user(role: UserRole::Analyst));

        $jwt = $this->jwt();
        $service = $this->service($users, $jwt);

        $result = $service->login(LoginRequest::fromArray(['email' => 'artem@example.com', 'password' => 'secret123'])->toDto());
        $payload = $jwt->decode($result->accessToken);

        self::assertSame(UserRole::Analyst, $payload->role);
        self::assertSame(1, $payload->userId);
        self::assertSame($result->expiresIn, $jwt->accessTtlSeconds());
    }

    #[Test]
    public function login_fails_for_an_unknown_email(): void
    {
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn(null);

        $this->expectException(InvalidCredentialsException::class);

        $this->service($users)
            ->login(LoginRequest::fromArray(['email' => 'nobody@example.com', 'password' => 'secret123'])->toDto());
    }

    #[Test]
    public function login_fails_for_a_wrong_password(): void
    {
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn($this->user());

        $this->expectException(InvalidCredentialsException::class);

        $this->service($users)
            ->login(LoginRequest::fromArray(['email' => 'artem@example.com', 'password' => 'wrong-password'])->toDto());
    }

    #[Test]
    public function a_banned_user_cannot_log_in(): void
    {
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn($this->user(banned: true));

        $this->expectException(AccountBannedException::class);

        $this->service($users)
            ->login(LoginRequest::fromArray(['email' => 'artem@example.com', 'password' => 'secret123'])->toDto());
    }

    #[Test]
    public function refreshing_rotates_the_token_and_rejects_the_old_one(): void
    {
        $user = $this->user();
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn($user);
        $users->method('findById')->willReturn($user);

        $refreshTokens = new InMemoryRefreshTokenRepository();
        $service = $this->service($users, refreshTokens: $refreshTokens);

        $issued = $service->login(LoginRequest::fromArray(['email' => 'artem@example.com', 'password' => 'secret123'])->toDto());
        $rotated = $service->refresh($issued->refreshToken);

        self::assertNotSame($issued->refreshToken, $rotated->refreshToken);

        $this->expectException(InvalidRefreshTokenException::class);

        $service->refresh($issued->refreshToken);
    }

    #[Test]
    public function logout_blacklists_the_access_token(): void
    {
        $blacklist = new InMemoryTokenBlacklistRepository();
        $service = $this->service($this->createStub(UserRepositoryInterface::class), blacklist: $blacklist);

        $jwt = $this->jwt();
        $payload = $jwt->decode($jwt->issueAccess($this->user(), 'session-1'));

        $service->logout($payload);

        self::assertTrue($blacklist->isRevoked($payload->jti));
    }

    #[Test]
    public function logging_out_ends_the_session_and_its_current_refresh_token(): void
    {
        $user = $this->user();
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn($user);
        $users->method('findById')->willReturn($user);
        $jwt = $this->jwt();
        $service = $this->service($users, $jwt);

        $issued = $service->login(LoginRequest::fromArray(['email' => 'artem@example.com', 'password' => 'secret123'])->toDto());
        $rotated = $service->refresh($issued->refreshToken);

        $service->logout($jwt->decode($issued->accessToken));

        $this->expectException(InvalidRefreshTokenException::class);

        $service->refresh($rotated->refreshToken);
    }

    #[Test]
    public function refreshing_fails_when_the_session_has_ended(): void
    {
        $user = $this->user();
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn($user);
        $users->method('findById')->willReturn($user);
        $sessions = new InMemorySessionRepository();
        $service = $this->service($users, sessions: $sessions);

        $issued = $service->login(LoginRequest::fromArray(['email' => 'artem@example.com', 'password' => 'secret123'])->toDto());
        $sessions->endAll($user->id);

        $this->expectException(InvalidRefreshTokenException::class);

        $service->refresh($issued->refreshToken);
    }

    #[Test]
    public function logging_out_blacklists_every_access_token_of_the_session(): void
    {
        $accessTokens = new InMemoryAccessTokenRepository();
        $blacklist = new InMemoryTokenBlacklistRepository();
        $service = $this->service($this->createStub(UserRepositoryInterface::class), blacklist: $blacklist, accessTokens: $accessTokens);
        $jwt = $this->jwt();
        $payload = $jwt->decode($jwt->issueAccess($this->user(), 'session-1'));
        $accessTokens->remember(new RefreshTokenDto(1, 'session-1'), new AccessTokenDto('earlier-jti', time() + 600));

        $service->logout($payload);

        self::assertTrue($blacklist->isRevoked('earlier-jti'));
    }

    #[Test]
    public function ending_all_sessions_blacklists_the_access_tokens_already_issued(): void
    {
        $accessTokens = new InMemoryAccessTokenRepository();
        $blacklist = new InMemoryTokenBlacklistRepository();
        $accessTokens->remember(new RefreshTokenDto(1, 'session-1'), new AccessTokenDto('jti-1', time() + 600));
        $sessions = $this->createStub(SessionRepositoryInterface::class);
        $sessions->method('listFor')->willReturn([new SessionDto('session-1', 1, '2026-01-01')]);

        (new SessionRevocationService(
            $sessions,
            new InMemoryRefreshTokenRepository(),
            new AccessTokenRevocationService($accessTokens, $blacklist),
        ))->revokeAllSessions(1);

        self::assertTrue($blacklist->isRevoked('jti-1'));
    }

    private function service(
        UserRepositoryInterface $users,
        ?JwtService $jwt = null,
        ?SessionRepositoryInterface $sessions = null,
        ?RefreshTokenRepositoryInterface $refreshTokens = null,
        ?TokenBlacklistRepositoryInterface $blacklist = null,
        ?InMemoryAccessTokenRepository $accessTokens = null,
    ): AuthService {
        $accessTokens ??= new InMemoryAccessTokenRepository();
        $blacklist ??= new InMemoryTokenBlacklistRepository();

        return new AuthService(
            $users,
            new PasswordService(),
            $jwt ?? $this->jwt(),
            $this->createStub(MailerInterface::class),
            $this->createStub(EventPublisherInterface::class),
            $this->appConfig(),
            $sessions ?? new InMemorySessionRepository(),
            $refreshTokens ?? new InMemoryRefreshTokenRepository(),
            $blacklist,
            new ImmediateTransactionManager(),
            $accessTokens,
            new AccessTokenRevocationService($accessTokens, $blacklist),
        );
    }

    private function user(UserRole $role = UserRole::Customer, bool $banned = false, bool $verified = true): UserDto
    {
        return new UserDto(
            1,
            'Artem',
            null,
            'artem@example.com',
            (new PasswordService())->hash('secret123'),
            $role,
            $banned,
            $verified ? '2026-01-01' : null,
            null,
            '2026-01-01',
            null,
        );
    }

    private function jwt(): JwtService
    {
        return new JwtService(new JwtConfig('unit-test-secret-0123456789abcdef0123456789', 3600, 2_592_000));
    }

    private function appConfig(): AppConfig
    {
        return new AppConfig([], 60, 60, 5, [], 'http://localhost:8081');
    }
}
