<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Materia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MateriaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Materia::query()->withCount('matriculas');

        if ($request->filled('activa')) {
            $query->where('activa', filter_var($request->query('activa'), FILTER_VALIDATE_BOOL));
        }

        if ($request->filled('buscar')) {
            $term = trim((string) $request->query('buscar'));
            $query->where(function ($q) use ($term): void {
                $q->where('nombre', 'like', "%{$term}%")
                    ->orWhere('codigo', 'like', "%{$term}%");
            });
        }

        $materias = $query->orderBy('codigo')->get();

        return response()->json([
            'success' => true,
            'message' => 'Listado de materias obtenido correctamente.',
            'data' => $materias,
            'meta' => [
                'total' => $materias->count(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $materia = Materia::withCount('matriculas')->find($id);

        if (! $materia) {
            return response()->json([
                'success' => false,
                'error_code' => 'MATERIA_NOT_FOUND',
                'message' => "No se encontro la materia con ID {$id}.",
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detalle de materia obtenido correctamente.',
            'data' => $materia,
        ]);
    }
}
