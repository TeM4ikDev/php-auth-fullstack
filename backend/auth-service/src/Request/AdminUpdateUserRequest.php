<?php

declare(strict_types=1);

namespace App\Request;

use App\Dto\AdminUpdateUserDto;
use App\Enum\UserRole;
use App\Request\Exception\ValidationException;

final class AdminUpdateUserRequest
{
    private function __construct(
        public readonly string $name,
        public readonly ?string $phone,
        public readonly string $email,
        public readonly UserRole $role,
        public readonly bool $banned,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $profile = UpdateProfileRequest::fromArray($data);
        $rawRole = is_string($data['role'] ?? null) ? strtoupper(trim($data['role'])) : '';
        $role = UserRole::tryFrom($rawRole);

        if ($role === null) {
            throw new ValidationException('Invalid role.');
        }

        if (!is_bool($data['banned'] ?? null)) {
            throw new ValidationException('Field "banned" must be a boolean.');
        }

        return new self($profile->name, $profile->phone, $profile->email, $role, $data['banned']);
    }

    public function toDto(): AdminUpdateUserDto
    {
        return new AdminUpdateUserDto($this->name, $this->phone, $this->email, $this->role, $this->banned);
    }
}
