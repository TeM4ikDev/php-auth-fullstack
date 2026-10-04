<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\UserDto;
use App\Repository\UserRepositoryInterface;
use App\Request\ChangePasswordRequest;
use App\Request\UpdateProfileRequest;
use App\Service\Exception\WrongCurrentPasswordException;

final class ProfileService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordService $password,
        private readonly SessionRevocationService $sessionRevocation,
    ) {
    }

    public function update(UserDto $user, UpdateProfileRequest $dto): UserDto
    {
        return $this->users->update($user->id, $dto);
    }

    /** Смена пароля отзывает все сессии — иначе украденный старый пароль всё ещё держал бы активный вход. */
    public function changePassword(UserDto $user, ChangePasswordRequest $dto): void
    {
        if (!$this->password->verify($dto->currentPassword, $user->passwordHash)) {
            throw new WrongCurrentPasswordException();
        }

        $this->users->updatePassword($user->id, $this->password->hash($dto->newPassword));
        $this->sessionRevocation->revokeAllSessions($user->id);
    }

    public function delete(UserDto $user): void
    {
        $this->users->softDelete($user->id);
        $this->sessionRevocation->revokeAllSessions($user->id);
    }
}
