<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $headerName = config('apikey.header', 'X-API-Key');
        $rawKey = trim((string) $request->header($headerName, ''));

        if ($rawKey === '') {
            return response()->json([
                'success' => false,
                'error_code' => 'API_KEY_MISSING',
                'message' => "Se requiere el encabezado {$headerName} para consumir este recurso.",
            ], Response::HTTP_UNAUTHORIZED);
        }

        $client = ApiClient::findByPlainKey($rawKey);

        if (! $client) {
            return response()->json([
                'success' => false,
                'error_code' => 'API_KEY_INVALID',
                'message' => 'La API Key proporcionada no es valida.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $client->active) {
            return response()->json([
                'success' => false,
                'error_code' => 'API_KEY_INACTIVE',
                'message' => 'La API Key se encuentra desactivada y no tiene acceso permitido.',
            ], Response::HTTP_FORBIDDEN);
        }

        // Registrar marca de ultimo uso sin loggear nunca el valor de la llave.
        $client->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->attributes->set('api_client', $client);

        return $next($request);
    }
}
