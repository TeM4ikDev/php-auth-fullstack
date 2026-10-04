<?php

declare(strict_types=1);

namespace Tests\Unit\Request;

use App\Request\UpdateProfileRequest;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UpdateProfileRequestTest extends TestCase
{
    #[Test]
    public function it_clears_an_empty_phone(): void
    {
        $dto = UpdateProfileRequest::fromArray(['name' => 'Artem', 'email' => 'a@b.com', 'phone' => '  ']);

        self::assertNull($dto->phone);
    }
}
