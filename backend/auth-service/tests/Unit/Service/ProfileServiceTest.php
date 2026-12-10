<?php

declare(strict_types=1);

namespace Tests\Unit\Service;

use App\Dto\ProfileDto;
use App\Dto\UserDto;
use App\Enum\UserRole;
use App\Repository\UserRepositoryInterface;
use App\Service\AccessTokenRevocationService;
use App\Service\Exception\EmailChangeNotAllowedException;
use App\Service\PasswordService;
use App\Service\ProfileService;
use App\Service\SessionRevocationService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Doubles\InMemoryAccessTokenRepository;
use Tests\Doubles\InMemoryRefreshTokenRepository;
use Tests\Doubles\InMemorySessionRepository;
use Tests\Doubles\InMemoryTokenBlacklistRepository;

final class ProfileServiceTest extends TestCase
{
    #[Test]
    public function a_verified_account_cannot_switch_to_an_unverified_address(): void
    {
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects(self::never())->method('update');

        $this->expectException(EmailChangeNotAllowedException::class);

        $this->service($users)->update($this->user(), new ProfileDto('Artem', null, 'someone-else@example.com'));
    }

    #[Test]
    public function the_name_and_phone_can_change_while_the_email_stays(): void
    {
        $user = $this->user();
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects(self::once())->method('update')->with(1, self::isInstanceOf(ProfileDto::class))->willReturn($user);

        $this->service($users)->update($user, new ProfileDto('New Name', '+100', 'ARTEM@example.com'));
    }

    private function service(UserRepositoryInterface $users): ProfileService
    {
        return new ProfileService(
            $users,
            new PasswordService(),
            new SessionRevocationService(
                new InMemorySessionRepository(),
                new InMemoryRefreshTokenRepository(),
                new AccessTokenRevocationService(new InMemoryAccessTokenRepository(), new InMemoryTokenBlacklistRepository()),
            ),
        );
    }

    private function user(): UserDto
    {
        return new UserDto(1, 'Artem', null, 'artem@example.com', 'hash', UserRole::Customer, false, '2026-01-01', null, '2026-01-01', null);
    }
}
