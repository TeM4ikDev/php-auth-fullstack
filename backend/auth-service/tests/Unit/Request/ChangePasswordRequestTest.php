<?php

declare(strict_types=1);

namespace Tests\Unit\Request;

use App\Request\ChangePasswordRequest;
use App\Request\Exception\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ChangePasswordRequestTest extends TestCase
{
    #[Test]
    public function it_rejects_a_short_new_password(): void
    {
        $this->expectException(ValidationException::class);

        ChangePasswordRequest::fromArray(['currentPassword' => 'secret123', 'newPassword' => 'short']);
    }

    #[Test]
    public function it_rejects_an_unchanged_password(): void
    {
        $this->expectException(ValidationException::class);

        ChangePasswordRequest::fromArray(['currentPassword' => 'secret123', 'newPassword' => 'secret123']);
    }

    #[Test]
    public function it_requires_the_current_one(): void
    {
        $this->expectException(ValidationException::class);

        ChangePasswordRequest::fromArray(['currentPassword' => '', 'newPassword' => 'newsecret123']);
    }
}
