<?php

declare(strict_types=1);

use App\Exceptions\AccessDeniedException;
use App\Exceptions\AuthenticationFailedException;
use App\Exceptions\BadRequestException;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\EntityConflictException;
use App\Exceptions\EntityNotFoundException;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::group([], __DIR__.'/../routes/webhooks.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['auth.jwt' => AuthenticateJwt::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([
            AuthenticationFailedException::class,
            AccessDeniedException::class,
            EntityNotFoundException::class,
            EntityConflictException::class,
            BusinessRuleException::class,
            BadRequestException::class,
        ]);

        $exceptions->render(function (BadRequestException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        });

        $exceptions->render(function (AuthenticationFailedException $e) {
            return response()->json(['error' => $e->getMessage()], 401);
        });

        $exceptions->render(function (AccessDeniedException $e) {
            return response()->json(['error' => $e->getMessage()], 403);
        });

        $exceptions->render(function (EntityNotFoundException $e) {
            return response()->json(['error' => $e->getMessage()], 404);
        });

        $exceptions->render(function (EntityConflictException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        });

        $exceptions->render(function (BusinessRuleException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        });

        $exceptions->render(function (HttpExceptionInterface $e) {
            return response()->json(['error' => $e->getMessage()], $e->getStatusCode(), $e->getHeaders());
        });

        $exceptions->render(function (ValidationException $e) {
            return response()->json(['error' => $e->getMessage(), 'errors' => $e->errors()], 422);
        });

        $exceptions->render(function (Throwable $e) {
            if ($e instanceof HttpResponseException || config('app.debug')) {
                return null;
            }

            return response()->json(['error' => 'Internal server error.'], 500);
        });
    })->create();
