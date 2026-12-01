<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class HttpBasicAuthMiddleware
{
    private const REALM = 'API Academica';

    /**
     * Handle an incoming request using stateless HTTP Basic Authentication (RFC 7617).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = $request->header('Authorization');

        if (! is_string($authorization) || trim($authorization) === '') {
            return $this->unauthorizedResponse('Se requiere autenticacion HTTP Basic.');
        }

        $trimmedHeader = trim($authorization);

        if (! preg_match('/^Basic(?:\s+(.*))?$/i', $trimmedHeader, $matches)) {
            return $this->unauthorizedResponse('Esquema de autenticacion no valido. Use HTTP Basic.');
        }

        $encodedCredentials = trim($matches[1] ?? '');

        if ($encodedCredentials === '') {
            return $this->badRequestResponse('Encabezado Authorization Basic vacio o mal formado.');
        }

        $decoded = base64_decode($encodedCredentials, true);

        if ($decoded === false || ! str_contains($decoded, ':')) {
            return $this->badRequestResponse('Credenciales HTTP Basic mal formadas.');
        }

        [$identifier, $password] = explode(':', $decoded, 2);

        if (trim($identifier) === '' || $password === '') {
            return $this->badRequestResponse('Debe proporcionar usuario o correo y contrasena validos.');
        }

        $user = $this->findUserByIdentifier(trim($identifier));

        if (! $user || ! Hash::check($password, $user->password)) {
            return $this->unauthorizedResponse('Credenciales invalidas.');
        }

        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);

        return $next($request);
    }

    /**
     * Resolve a user by unique email first, or unique username.
     */
    private function findUserByIdentifier(string $identifier): ?User
    {
        $user = User::where('email', $identifier)->first();

        if ($user !== null) {
            return $user;
        }

        $byName = User::where('name', $identifier)->limit(2)->get();

        return $byName->count() === 1 ? $byName->first() : null;
    }

    /**
     * Return a 401 Unauthorized response with the WWW-Authenticate Basic challenge.
     */
    private function unauthorizedResponse(string $message): JsonResponse
    {
        return response()
            ->json([
                'message' => $message,
                'error' => 'unauthorized',
            ], Response::HTTP_UNAUTHORIZED)
            ->header(
                'WWW-Authenticate',
                sprintf('Basic realm="%s", charset="UTF-8"', self::REALM)
            );
    }

    /**
     * Return a 400 Bad Request response for syntactically malformed credentials.
     */
    private function badRequestResponse(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'error' => 'bad_request',
        ], Response::HTTP_BAD_REQUEST);
    }
}

