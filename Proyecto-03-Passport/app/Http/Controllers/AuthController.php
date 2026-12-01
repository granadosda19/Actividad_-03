<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user?->token();

        return response()->json([
            'message' => 'Token válido.',
            'authenticated_as' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ] : null,
            'token' => $token ? [
                'id' => $token->id,
                'client_id' => $token->client_id,
                'scopes' => $token->scopes,
                'revoked' => $token->revoked,
                'expires_at' => $token->expires_at,
            ] : null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->token();

        if ($token) {
            $token->revoke();
        }

        return response()->json([
            'message' => 'Token revocado correctamente.',
        ]);
    }
}
