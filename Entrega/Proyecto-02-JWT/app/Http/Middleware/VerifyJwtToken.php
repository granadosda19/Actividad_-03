<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\JWTAuth;

class VerifyJwtToken
{
    public function __construct(private readonly JWTAuth $auth) {}

    public function handle(Request $request, Closure $next): mixed
    {
        if (! $this->auth->parser()->setRequest($request)->hasToken()) {
            return $this->unauthorized('Token JWT no proporcionado.');
        }

        try {
            $user = $this->auth->parseToken()->authenticate();
        } catch (TokenExpiredException $exception) {
            return $this->unauthorized('Token JWT expirado.');
        } catch (TokenInvalidException $exception) {
            return $this->unauthorized('Token JWT inválido o revocado.');
        } catch (JWTException $exception) {
            return $this->unauthorized('No se pudo autenticar con el token JWT.');
        }

        if ($user === false || $user === null) {
            return $this->unauthorized('El usuario del token no existe.');
        }

        Auth::guard('api')->setUser($user);
        $request->setUserResolver(fn (): mixed => $user);

        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 401)
            ->header('WWW-Authenticate', 'Bearer error="invalid_token"');
    }
}
