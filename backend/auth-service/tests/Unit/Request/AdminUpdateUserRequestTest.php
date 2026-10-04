<?php

declare(strict_types=1);

namespace Tests\Unit\Request;

use App\Enum\UserRole;
use App\Request\AdminUpdateUserRequest;
use App\Request\Exception\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AdminUpdateUserRequestTest extends TestCase
{
    #[Test]
    public function it_parses_the_role_case_insensitively(): void
    {
        $dto = AdminUpdateUserRequest::fromArray([
            'name' => 'Artem',
            'email' => 'a@b.com',
            'role' => 'analyst',
            'banned' => true,
        ]);

        self::assertSame(UserRole::Analyst, $dto->role);
        self::assertTrue($dto->banned);
    }

    #[Test]
    public function it_rejects_an_unknown_role(): void
    {
        $this->expectException(ValidationException::class);

        AdminUpdateUserRequest::fromArray([
            'name' => 'Artem',
            'email' => 'a@b.com',
            'role' => 'SUPERUSER',
            'banned' => false,
        ]);
    }

    #[Test]
    public function it_rejects_a_non_boolean_banned_flag(): void
    {
        $this->expectException(ValidationException::class);

        AdminUpdateUserRequest::fromArray([
            'name' => 'Artem',
            'email' => 'a@b.com',
            'role' => 'CUSTOMER',
            'banned' => 'yes',
        ]);
    }
}
