<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Rutas protegidas con Laravel Sanctum
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    Route::apiResource('estudiantes', EstudianteController::class)->only(['index', 'show', 'store']);
    Route::get('/materias', [MateriaController::class, 'index'])->name('materias.index');
    Route::get('/matriculas', [MatriculaController::class, 'index'])->name('matriculas.index');
});
