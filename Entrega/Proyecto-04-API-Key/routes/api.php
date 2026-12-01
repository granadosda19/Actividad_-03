<?php

use App\Http\Controllers\Api\ApiClientStatusController;
use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'service' => 'api-academica-apikey',
        'auth_mechanism' => 'API Key (X-API-Key)',
        'status' => 'ok',
    ]);
});

Route::middleware(['api.key', 'throttle:api-key'])->group(function (): void {
    // Rutas de consulta de materias protegidas por API Key
    Route::get('/materias', [MateriaController::class, 'index']);
    Route::get('/materias/{id}', [MateriaController::class, 'show'])->whereNumber('id');

    // Rutas del escenario academico protegidas por API Key
    Route::get('/estudiantes', [EstudianteController::class, 'index']);
    Route::get('/estudiantes/{id}', [EstudianteController::class, 'show'])->whereNumber('id');
    Route::post('/estudiantes', [EstudianteController::class, 'store']);
    Route::get('/matriculas', [MatriculaController::class, 'index']);

    // Identidad segura de la aplicacion cliente (nunca expone la clave ni su hash)
    Route::get('/cliente', [ApiClientStatusController::class, 'show']);
});
