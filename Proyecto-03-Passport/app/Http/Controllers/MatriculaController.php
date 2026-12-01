<?php

namespace App\Http\Controllers;

use App\Models\Matricula;
use Illuminate\Http\JsonResponse;

class MatriculaController extends Controller
{
    public function index(): JsonResponse
    {
        $matriculas = Matricula::with(['estudiante:id,nombre,apellidos,correo', 'materia:id,codigo,nombre,creditos'])
            ->orderBy('id')
            ->get();

        return response()->json($matriculas);
    }
}
