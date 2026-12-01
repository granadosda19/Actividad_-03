<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Materia;
use Illuminate\Http\JsonResponse;

class MateriaController extends Controller
{
    /**
     * List all available materias.
     */
    public function index(): JsonResponse
    {
        $materias = Materia::orderBy('id')->get();

        return response()->json([
            'data' => $materias,
        ]);
    }
}

