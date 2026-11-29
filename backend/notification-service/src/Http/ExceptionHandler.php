<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Exception\HttpException;
use App\Service\Exception\InvalidTokenException;
use App\Service\Exception\NotificationNotFoundException;
use App\Service\Exception\NotReplayableException;
use App\Service\Exception\TokenRevokedException;
use InvalidArgumentException;
use Throwable;

final class ExceptionHandler
{
    private const DOMAIN_STATUSES = [
        InvalidTokenException::class => 401,
        TokenRevokedException::class => 401,
        NotificationNotFoundException::class => 404,
        NotReplayableException::class => 422,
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
