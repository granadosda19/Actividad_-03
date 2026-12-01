<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ValidateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $headerName = config('apikey.header', 'X-API-Key');
        $rawKey = trim((string) $request->header($headerName, ''));

        if ($rawKey === '') {
            Log::warning('Solicitud rechazada por ausencia de API Key.', [
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'error_code' => 'API_KEY_MISSING',
                'message' => "Se requiere el encabezado {$headerName} para consumir este recurso.",
            ], Response::HTTP_UNAUTHORIZED);
        }

        $client = ApiClient::findByPlainKey($rawKey);

        if (! $client) {
            Log::warning('Solicitud rechazada por API Key invalida.', [
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'error_code' => 'API_KEY_INVALID',
                'message' => 'La API Key proporcionada no es valida.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $client->active) {
            Log::warning('Solicitud rechazada por API Key desactivada.', [
                'client_id' => $client->id,
                'client_name' => $client->name,
                'key_prefix' => $client->key_prefix,
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'error_code' => 'API_KEY_INACTIVE',
                'message' => 'La API Key se encuentra desactivada y no tiene acceso permitido.',
            ], Response::HTTP_FORBIDDEN);
        }

        // Registrar informacion basica de uso sin almacenar nunca la API Key completa en los logs.
        $client->forceFill(['last_used_at' => now()])->saveQuietly();
        Log::info('Consumo autorizado mediante API Key.', [
            'client_id' => $client->id,
            'client_name' => $client->name,
            'key_prefix' => $client->key_prefix,
            'method' => $request->method(),
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        $request->attributes->set('api_client', $client);

        return $next($request);
    }
}
