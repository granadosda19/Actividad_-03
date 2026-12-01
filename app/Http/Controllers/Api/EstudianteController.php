<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreEstudianteRequest;
use App\Http\Resources\EstudianteResource;
use App\Models\Estudiante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EstudianteController extends Controller
{
    /**
     * Lista todos los estudiantes registrados.
     */
    public function index(): AnonymousResourceCollection
    {
        $estudiantes = Estudiante::query()
            ->orderBy('id')
            ->get();

        return EstudianteResource::collection($estudiantes);
    }

    /**
     * Consulta un estudiante específico junto con sus matrículas y materias.
     */
    public function show(Estudiante $estudiante): EstudianteResource
    {
        $estudiante->load('matriculas.materia');

        return EstudianteResource::make($estudiante);
    }

    /**
     * Registra un nuevo estudiante.
     */
    public function store(StoreEstudianteRequest $request): JsonResponse
    {
        $estudiante = Estudiante::query()->create($request->validated());

        return EstudianteResource::make($estudiante)
            ->response()
            ->setStatusCode(201);
    }
}
