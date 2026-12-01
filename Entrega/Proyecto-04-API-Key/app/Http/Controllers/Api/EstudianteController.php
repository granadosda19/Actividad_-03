<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEstudianteRequest;
use App\Models\Estudiante;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class EstudianteController extends Controller
{
    public function index(): JsonResponse
    {
        $estudiantes = Estudiante::withCount('matriculas')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Listado de estudiantes obtenido correctamente.',
            'data' => $estudiantes,
            'meta' => [
                'total' => $estudiantes->count(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $estudiante = Estudiante::with(['matriculas.materia'])->find($id);

        if (! $estudiante) {
            return response()->json([
                'success' => false,
                'error_code' => 'ESTUDIANTE_NOT_FOUND',
                'message' => "No se encontro el estudiante con ID {$id}.",
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detalle del estudiante obtenido correctamente.',
            'data' => $estudiante,
        ]);
    }

    public function store(StoreEstudianteRequest $request): JsonResponse
    {
        $estudiante = Estudiante::create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Estudiante creado correctamente.',
            'data' => $estudiante,
        ], Response::HTTP_CREATED);
    }
}
