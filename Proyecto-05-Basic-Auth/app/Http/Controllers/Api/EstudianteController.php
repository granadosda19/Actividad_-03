<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEstudianteRequest;
use App\Models\Estudiante;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class EstudianteController extends Controller
{
    /**
     * List all registered estudiantes.
     */
    public function index(): JsonResponse
    {
        $estudiantes = Estudiante::orderBy('id')->get();

        return response()->json([
            'data' => $estudiantes,
        ]);
    }

    /**
     * Show a single estudiante with their matriculas and materias.
     */
    public function show(Estudiante $estudiante): JsonResponse
    {
        $estudiante->load('matriculas.materia');

        return response()->json([
            'data' => $estudiante,
        ]);
    }

    /**
     * Register a new estudiante.
     */
    public function store(StoreEstudianteRequest $request): JsonResponse
    {
        $estudiante = Estudiante::create($request->validated());

        return response()->json([
            'message' => 'Estudiante registrado correctamente.',
            'data' => $estudiante,
        ], Response::HTTP_CREATED);
    }
}

