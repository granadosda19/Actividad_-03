<?php

namespace App\Http\Controllers;

use App\Models\Estudiante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EstudianteController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Estudiante::orderBy('id')->get());
    }

    public function show(Estudiante $estudiante): JsonResponse
    {
        return response()->json($estudiante);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:255', Rule::unique('estudiantes', 'correo')],
            'identificacion' => ['required', 'string', 'max:50', Rule::unique('estudiantes', 'identificacion')],
            'fecha_nacimiento' => ['required', 'date'],
        ]);

        $estudiante = Estudiante::create($data);

        return response()->json($estudiante, 201);
    }
}
