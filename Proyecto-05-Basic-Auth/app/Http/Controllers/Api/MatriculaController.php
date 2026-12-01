<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Matricula;
use Illuminate\Http\JsonResponse;

class MatriculaController extends Controller
{
    /**
     * List all matriculas with estudiante and materia details.
     */
    public function index(): JsonResponse
    {
        $matriculas = Matricula::with(['estudiante', 'materia'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $matriculas,
        ]);
    }
}

