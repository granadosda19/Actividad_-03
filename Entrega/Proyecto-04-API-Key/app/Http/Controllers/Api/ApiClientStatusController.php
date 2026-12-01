<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ApiClientStatusController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var ApiClient $client */
        $client = $request->attributes->get('api_client');

        return response()->json([
            'success' => true,
            'message' => 'Aplicacion cliente autenticada mediante API Key.',
            'data' => [
                'id' => $client->id,
                'name' => $client->name,
                'description' => $client->description,
                'key_prefix' => $client->key_prefix.'...',
                'active' => $client->active,
                'last_used_at' => $client->last_used_at?->toIso8601String(),
                'identifies' => 'application',
            ],
        ]);
    }

    public function revoke(Request $request): JsonResponse
    {
        /** @var ApiClient $client */
        $client = $request->attributes->get('api_client');
        $client->update(['active' => false]);

        Log::info('API Key revocada por el cliente autenticado.', [
            'client_id' => $client->id,
            'client_name' => $client->name,
            'key_prefix' => $client->key_prefix,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'La API Key de esta aplicacion ha sido desactivada correctamente.',
            'data' => [
                'id' => $client->id,
                'name' => $client->name,
                'key_prefix' => $client->key_prefix.'...',
                'active' => false,
            ],
        ]);
    }
}
