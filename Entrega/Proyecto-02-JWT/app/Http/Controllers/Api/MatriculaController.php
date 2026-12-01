<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MatriculaResource;
use App\Models\Matricula;
use Illuminate\Http\JsonResponse;

class MatriculaController extends Controller
{
    public function index(): JsonResponse
    {
        $matriculas = Matricula::with(['estudiante', 'materia'])->latest()->get();

        return MatriculaResource::collection($matriculas)->response();
    }
}
