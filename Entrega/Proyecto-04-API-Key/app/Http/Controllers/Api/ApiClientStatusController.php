<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
