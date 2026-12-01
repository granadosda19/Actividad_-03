<?php

use App\Http\Middleware\VerifyJwtToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['jwt.verify' => VerifyJwtToken::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (JWTException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $message = match (true) {
                $exception instanceof TokenExpiredException => 'Token JWT expirado.',
                $exception instanceof TokenInvalidException => 'Token JWT inválido o revocado.',
                default => 'No se pudo autenticar con el token JWT.',
            };

            return response()->json(['message' => $message], 401)
                ->header('WWW-Authenticate', 'Bearer error="invalid_token"');
        });
    })->create();
