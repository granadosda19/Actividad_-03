<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/status', function (): JsonResponse {
    return response()->json([
        'service' => config('app.name'),
        'auth_mechanism' => 'HTTP Basic Authentication',
        'status' => 'ok',
    ]);
});

Route::middleware('auth.basic.api')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/estudiantes', [EstudianteController::class, 'index']);
    Route::get('/estudiantes/{estudiante}', [EstudianteController::class, 'show'])
        ->whereNumber('estudiante');
    Route::post('/estudiantes', [EstudianteController::class, 'store']);

    Route::get('/materias', [MateriaController::class, 'index']);
    Route::get('/matriculas', [MatriculaController::class, 'index']);
});

