<?php

declare(strict_types=1);

namespace Tests\Unit\Request;

use App\Request\Exception\ValidationException;
use App\Request\LoginRequest;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LoginRequestTest extends TestCase
{
    #[Test]
    public function it_normalizes_email(): void
    {
        self::assertSame('a@b.com', LoginRequest::fromArray(['email' => ' A@B.com ', 'password' => 'x'])->email);
    }

    #[Test]
    public function it_rejects_empty_fields(): void
    {
        $this->expectException(ValidationException::class);

        LoginRequest::fromArray(['email' => '', 'password' => '']);
    }
}
