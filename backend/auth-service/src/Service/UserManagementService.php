<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\AdminUpdateUserDto;
use App\Dto\ProfileDto;
use App\Dto\UserDto;
use App\Dto\UserListDto;
use App\Enum\UserRole;
use App\Repository\UserRepositoryInterface;
use App\Service\Exception\AccessDeniedException;
use App\Service\Exception\OwnRoleChangeException;
use App\Service\Exception\SelfBanException;
use App\Service\Exception\UserNotFoundException;

final class UserManagementService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AccessPolicy $policy,
        private readonly SessionRevocationService $sessionRevocation,
    ) {
    }

    public function list(int $page, int $perPage, ?string $search = null): UserListDto
    {
        $offset = ($page - 1) * $perPage;

        return new UserListDto(
            $this->users->findAll($perPage, $offset, $search),
            $this->users->countAll($search),
        );
    }

    public function find(int $id): UserDto
    {
        $user = $this->users->findByIdIncludingDeleted($id);

        if ($user === null) {
            throw new UserNotFoundException($id);
        }

        return $user;
    }

    public function update(UserDto $actor, int $id, AdminUpdateUserDto $dto): UserDto
    {
        $target = $this->find($id);

        if (!$this->policy->canUpdateUser($actor, $target->id)) {
            throw new AccessDeniedException();
        }

        if ($target->role !== $dto->role && !$this->policy->canChangeRole($actor, $target->id)) {
            throw new OwnRoleChangeException();
        }

        if ($target->banned !== $dto->banned && !$this->policy->canBan($actor, $target->id)) {
            throw new SelfBanException();
        }

        $updated = $this->users->update($target->id, new ProfileDto($dto->name, $dto->phone, $dto->email));

        if ($target->role !== $dto->role) {
            $updated = $this->users->setRole($updated->id, $dto->role);
            $this->sessionRevocation->revokeAllSessions($updated->id);
        }

        if ($target->banned !== $dto->banned) {
            $updated = $this->users->setBanned($updated->id, $dto->banned);
            $this->sessionRevocation->revokeAllSessions($updated->id);
        }

        return $updated;
    }

    public function setBanned(UserDto $actor, int $id, bool $banned): UserDto
    {
        $target = $this->find($id);

        if (!$this->policy->canBan($actor, $target->id)) {
            throw new SelfBanException();
        }

        $updated = $this->users->setBanned($target->id, $banned);
        $this->sessionRevocation->revokeAllSessions($target->id);

        return $updated;
    }

    public function setRole(UserDto $actor, int $id, UserRole $role): UserDto
    {
        $target = $this->find($id);

        if (!$this->policy->canChangeRole($actor, $target->id)) {
            throw new OwnRoleChangeException();
        }

        $updated = $this->users->setRole($target->id, $role);
        $this->sessionRevocation->revokeAllSessions($target->id);

        return $updated;
    }
}
