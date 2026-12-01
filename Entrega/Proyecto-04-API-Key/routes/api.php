<?php

use App\Http\Controllers\Api\ApiClientStatusController;
use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use Illuminate\Support\Facades\Route;

// Ruta publica para verificar disponibilidad del servicio sin requerir API Key
Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'service' => 'api-academica-apikey',
        'auth_mechanism' => 'API Key (X-API-Key)',
        'status' => 'ok',
    ]);
});

Route::middleware(['api.key', 'throttle:api-key'])->group(function (): void {
    // Identidad segura del consumidor (aplicacion) y revocacion de credencial
    Route::get('/me', [ApiClientStatusController::class, 'show']);
    Route::post('/logout', [ApiClientStatusController::class, 'revoke']);

    // Rutas de consulta de materias protegidas por API Key
    Route::get('/materias', [MateriaController::class, 'index']);
    Route::get('/materias/{id}', [MateriaController::class, 'show'])->whereNumber('id');

    // Rutas del escenario academico protegidas por API Key
    Route::get('/estudiantes', [EstudianteController::class, 'index']);
    Route::get('/estudiantes/{id}', [EstudianteController::class, 'show'])->whereNumber('id');
    Route::post('/estudiantes', [EstudianteController::class, 'store']);
    Route::get('/matriculas', [MatriculaController::class, 'index']);
});
