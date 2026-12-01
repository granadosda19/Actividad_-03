<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEstudianteRequest;
use App\Http\Resources\EstudianteResource;
use App\Models\Estudiante;
use Illuminate\Http\JsonResponse;

class EstudianteController extends Controller
{
    public function index(): JsonResponse
    {
        return EstudianteResource::collection(Estudiante::query()->latest()->get())->response();
    }

    public function show(int $id): JsonResponse
    {
        $estudiante = Estudiante::with('matriculas.materia')->find($id);

        if (! $estudiante) {
            return response()->json(['message' => 'Estudiante no encontrado.'], 404);
        }

        return (new EstudianteResource($estudiante))->response();
    }

    public function store(StoreEstudianteRequest $request): JsonResponse
    {
        $estudiante = Estudiante::create($request->validated());

        return (new EstudianteResource($estudiante))->response()->setStatusCode(201);
    }
}
