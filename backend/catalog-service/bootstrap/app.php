<?php

use App\Http\Exception\HttpException;
use App\Http\Middleware\AuthenticateJwt;
use App\Http\Middleware\RequireCatalogAdmin;
use App\Http\Middleware\ResolveStoreScope;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.jwt' => AuthenticateJwt::class,
            'catalog.admin' => RequireCatalogAdmin::class,
            'catalog.store' => ResolveStoreScope::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Единый контракт ошибки API, как в auth-service/notification-service: {"error": "..."}.
        $exceptions->render(function (HttpException $e, Request $request) {
            return response()->json(['error' => $e->getMessage()], $e->statusCode(), $e->headers());
        });

        // FormRequest-валидация Laravel по умолчанию отдаёт {"message":..., "errors": {...}} —
        // приводим к тому же контракту {"error": "..."}, что и везде в проекте.
        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json(['error' => $e->getMessage()], 422);
        });
    })->create();
