<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\UserDto;

final class AccessPolicy
{
    public function canViewUser(UserDto $actor, int $targetUserId): bool
    {
        return $this->isSelf($actor, $targetUserId) || $actor->role->canManageUsers();
    }

    public function canUpdateUser(UserDto $actor, int $targetUserId): bool
    {
        return $this->isSelf($actor, $targetUserId) || $actor->role->canManageUsers();
    }

    public function canBan(UserDto $actor, int $targetUserId): bool
    {
        return $actor->role->canManageUsers() && !$this->isSelf($actor, $targetUserId);
    }

    public function canChangeRole(UserDto $actor, int $targetUserId): bool
    {
        return $actor->role->canManageUsers() && !$this->isSelf($actor, $targetUserId);
    }

    private function isSelf(UserDto $actor, int $targetUserId): bool
    {
        return $actor->id === $targetUserId;
    }
}
