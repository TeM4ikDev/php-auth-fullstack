<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Exception\HttpException;
use App\Repository\Exception\EmailAlreadyTakenException;
use App\Service\Exception\AccessDeniedException;
use App\Service\Exception\AccountBannedException;
use App\Service\Exception\EmailNotVerifiedException;
use App\Service\Exception\InvalidCredentialsException;
use App\Service\Exception\InvalidRefreshTokenException;
use App\Service\Exception\InvalidTokenException;
use App\Service\Exception\InvalidVerificationTokenException;
use App\Service\Exception\OwnRoleChangeException;
use App\Service\Exception\SelfBanException;
use App\Service\Exception\TokenRevokedException;
use App\Service\Exception\UserNotFoundException;
use App\Service\Exception\WrongCurrentPasswordException;
use App\Service\Exception\EmailChangeNotAllowedException;
use InvalidArgumentException;
use Throwable;

final class ExceptionHandler
{
    private const DOMAIN_STATUSES = [
        InvalidCredentialsException::class => 401,
        InvalidRefreshTokenException::class => 401,
        InvalidTokenException::class => 401,
        TokenRevokedException::class => 401,
        AccessDeniedException::class => 403,
        AccountBannedException::class => 403,
        EmailNotVerifiedException::class => 403,
        OwnRoleChangeException::class => 403,
        SelfBanException::class => 403,
        UserNotFoundException::class => 404,
        EmailAlreadyTakenException::class => 409,
        EmailChangeNotAllowedException::class => 422,
        InvalidVerificationTokenException::class => 422,
        WrongCurrentPasswordException::class => 422,
    ];

    public function __construct(private readonly ResponseFactory $response)
    {
    }

    public function render(Throwable $e): Response
    {
        if ($e instanceof HttpException) {
            $response = $this->response->error($e->getMessage(), $e->statusCode());

            foreach ($e->headers() as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        }

        $status = self::DOMAIN_STATUSES[$e::class] ?? null;

        if ($status !== null) {
            return $this->response->error($e->getMessage(), $status);
        }

        if ($e instanceof InvalidArgumentException) {
            return $this->response->error($e->getMessage(), 422);
        }

        error_log((string) $e);

        return $this->response->error('Internal server error.', 500);
    }
}
