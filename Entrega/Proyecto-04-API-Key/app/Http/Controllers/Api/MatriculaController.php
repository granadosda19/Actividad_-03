<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Matricula;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatriculaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Matricula::with(['estudiante', 'materia']);

        if ($request->filled('periodo')) {
            $query->where('periodo', (string) $request->query('periodo'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', (string) $request->query('estado'));
        }

        $matriculas = $query->orderByDesc('fecha_matricula')->get();

        return response()->json([
            'success' => true,
            'message' => 'Listado de matriculas obtenido correctamente.',
            'data' => $matriculas,
            'meta' => [
                'total' => $matriculas->count(),
            ],
        ]);
    }
}
