<?php

declare(strict_types=1);

namespace App\Service;

use App\Config\AppConfig;
use App\Dto\AuthResultDto;
use App\Dto\CreateUserDto;
use App\Dto\LoginDto;
use App\Dto\RegisterDto;
use App\Dto\SessionDto;
use App\Dto\TokenPayloadDto;
use App\Dto\UserDto;
use App\Enum\TokenType;
use App\Messaging\EventPublisherInterface;
use App\Repository\RefreshTokenRepositoryInterface;
use App\Repository\SessionRepositoryInterface;
use App\Repository\TokenBlacklistRepositoryInterface;
use App\Repository\TransactionManagerInterface;
use App\Repository\UserRepositoryInterface;
use App\Dto\AccessTokenDto;
use App\Dto\RefreshTokenDto;
use App\Repository\AccessTokenRepositoryInterface;
use App\Service\Exception\AccountBannedException;
use App\Service\Exception\EmailNotVerifiedException;
use App\Service\Exception\InvalidCredentialsException;
use App\Service\Exception\InvalidRefreshTokenException;
use App\Service\Exception\InvalidVerificationTokenException;
use Throwable;

final class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordService $password,
        private readonly JwtService $jwt,
        private readonly MailerInterface $mailer,
        private readonly EventPublisherInterface $eventPublisher,
        private readonly AppConfig $appConfig,
        private readonly SessionRepositoryInterface $sessions,
        private readonly RefreshTokenRepositoryInterface $refreshTokens,
        private readonly TokenBlacklistRepositoryInterface $blacklist,
        private readonly TransactionManagerInterface $transactions,
        private readonly AccessTokenRepositoryInterface $accessTokens,
        private readonly AccessTokenRevocationService $accessTokenRevocation,
    ) {
    }

    public function register(RegisterDto $dto): UserDto
    {
        $verificationToken = bin2hex(random_bytes(32));

        $user = $this->transactions->transaction(function () use ($dto, $verificationToken): UserDto {
            $user = $this->users->create(new CreateUserDto(
                $dto->name,
                $dto->email,
                $this->password->hash($dto->password),
                $verificationToken,
                $dto->phone,
            ));
            $this->publishUserRegistered($user);

            return $user;
        });

        $this->sendVerificationEmail($user, $verificationToken);

        return $user;
    }

    public function login(LoginDto $dto): AuthResultDto
    {
        $user = $this->users->findByEmail($dto->email);

        if ($user === null || !$this->password->verify($dto->password, $user->passwordHash)) {
            throw new InvalidCredentialsException();
        }

        if ($user->banned) {
            throw new AccountBannedException();
        }

        if (!$user->isEmailVerified()) {
            throw new EmailNotVerifiedException();
        }

        $sessionId = $this->startSession($user->id);

        return $this->issueTokenPair($user, $sessionId);
    }

    public function refresh(string $refreshToken): AuthResultDto
    {
        $payload = $this->jwt->decode($refreshToken);

        if ($payload->type !== TokenType::Refresh) {
            throw new InvalidRefreshTokenException();
        }

        $stored = $this->refreshTokens->findByToken($refreshToken);

        if ($stored === null) {
            throw new InvalidRefreshTokenException();
        }

        $user = $this->users->findById($stored->userId);

        if ($user === null || $user->banned) {
            throw new InvalidRefreshTokenException();
        }

        if (!$this->sessions->exists($user->id, $stored->sessionId)) {
            throw new InvalidRefreshTokenException();
        }

        if (!$this->refreshTokens->delete($refreshToken)) {
            throw new InvalidRefreshTokenException();
        }

        $this->sessions->touch($user->id, $stored->sessionId, $this->jwt->refreshTtlSeconds());

        return $this->issueTokenPair($user, $stored->sessionId);
    }

    public function logout(TokenPayloadDto $accessPayload): void
    {
        $this->blacklist->revoke($accessPayload->jti, $accessPayload->expiresAt - time());

        $this->accessTokenRevocation->revokeForSession(new RefreshTokenDto($accessPayload->userId, $accessPayload->sessionId));
        $this->refreshTokens->deleteForSession($accessPayload->userId, $accessPayload->sessionId);
        $this->sessions->end($accessPayload->userId, $accessPayload->sessionId);
    }

    public function verifyEmail(string $token): UserDto
    {
        $user = $this->users->findByVerificationToken($token);

        if ($user === null) {
            throw new InvalidVerificationTokenException();
        }

        return $this->users->markEmailVerified($user->id);
    }

    public function findById(int $id): ?UserDto
    {
        return $this->users->findById($id);
    }

    private function startSession(int $userId): string
    {
        $sessionId = bin2hex(random_bytes(16));

        $this->sessions->start(
            new SessionDto($sessionId, $userId, gmdate(DATE_ATOM)),
            $this->jwt->refreshTtlSeconds(),
        );

        return $sessionId;
    }

    private function issueTokenPair(UserDto $user, string $sessionId): AuthResultDto
    {
        $accessToken = $this->jwt->issueAccess($user, $sessionId);
        $refreshToken = $this->jwt->issueRefresh($user, $sessionId);

        $this->refreshTokens->store($refreshToken, $user->id, $sessionId, $this->jwt->refreshTtlSeconds());

        $access = $this->jwt->decode($accessToken);
        $this->accessTokens->remember(new RefreshTokenDto($user->id, $sessionId), new AccessTokenDto($access->jti, $access->expiresAt));

        return new AuthResultDto($accessToken, $refreshToken, $this->jwt->accessTtlSeconds(), $user);
    }

    private function sendVerificationEmail(UserDto $user, string $token): void
    {
        $link = sprintf('%s/verify-email?token=%s', rtrim($this->appConfig->clientUrl, '/'), $token);
        $body = "Hi {$user->name},\n\nPlease confirm your email by opening the link below:\n{$link}\n\n"
            . "If you did not create an account, you can ignore this email.";

        try {
            $this->mailer->send($user->email, 'Confirm your email', $body);
        } catch (Throwable $e) {
            error_log('Failed to send verification email: ' . $e->getMessage());
        }
    }

    private function publishUserRegistered(UserDto $user): void
    {
        $this->eventPublisher->publish('user.registered', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }
}
