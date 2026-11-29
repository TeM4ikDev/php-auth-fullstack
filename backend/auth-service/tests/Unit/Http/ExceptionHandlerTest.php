<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\ExceptionHandler;
use App\Http\ResponseFactory;
use App\Repository\Exception\EmailAlreadyTakenException;
use App\Service\Exception\AccountBannedException;
use App\Service\Exception\InvalidCredentialsException;
use App\Service\Exception\UserNotFoundException;
use App\Service\Exception\WrongCurrentPasswordException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ExceptionHandlerTest extends TestCase
{
    #[Test]
    #[DataProvider('domainExceptions')]
    public function a_domain_exception_gets_its_http_status(Throwable $exception, int $status): void
    {
        $response = (new ExceptionHandler(new ResponseFactory()))->render($exception);

        self::assertSame($status, $response->status());
    }

    public static function domainExceptions(): array
    {
        return [
            'bad credentials' => [new InvalidCredentialsException(), 401],
            'banned account' => [new AccountBannedException(), 403],
            'missing user' => [new UserNotFoundException(5), 404],
            'taken email' => [new EmailAlreadyTakenException('a@b.com'), 409],
            'wrong password' => [new WrongCurrentPasswordException(), 422],
        ];
    }
}
