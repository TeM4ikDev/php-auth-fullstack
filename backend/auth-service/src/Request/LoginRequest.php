<?php

declare(strict_types=1);

namespace App\Request;

use App\Dto\LoginDto;
use App\Request\Exception\ValidationException;

final class LoginRequest
{
    private function __construct(
        public readonly string $email,
        public readonly string $password,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';

        if ($email === '' || $password === '') {
            throw new ValidationException('Please provide a valid email address and password.');
        }

        return new self(strtolower($email), $password);
    }

    public function toDto(): LoginDto
    {
        return new LoginDto($this->email, $this->password);
    }
}
