<?php

declare(strict_types=1);

namespace App\Request;

use App\Dto\RegisterDto;
use App\Request\Exception\ValidationException;

final class RegisterRequest
{
    public const MIN_PASSWORD_LENGTH = 8;

    private function __construct(
        public readonly string $name,
        public readonly ?string $phone,
        public readonly string $email,
        public readonly string $password,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
        $email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $phone = is_string($data['phone'] ?? null) ? trim($data['phone']) : '';

        if ($name === '') {
            throw new ValidationException('Name is required.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException('Invalid email address.');
        }

        if ($phone !== '' && preg_match('/^\+?[\d\s()-]{5,32}$/', $phone) !== 1) {
            throw new ValidationException('Invalid phone number.');
        }

        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new ValidationException(
                sprintf('Password must be at least %d characters long.', self::MIN_PASSWORD_LENGTH),
            );
        }

        return new self($name, $phone === '' ? null : $phone, strtolower($email), $password);
    }

    public function toDto(): RegisterDto
    {
        return new RegisterDto($this->name, $this->phone, $this->email, $this->password);
    }
}
