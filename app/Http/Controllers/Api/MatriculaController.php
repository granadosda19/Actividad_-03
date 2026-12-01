<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MatriculaResource;
use App\Models\Matricula;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MatriculaController extends Controller
{
    /**
     * Lista todas las matrículas con su estudiante y materia asociados.
     */
    public function index(): AnonymousResourceCollection
    {
        $matriculas = Matricula::query()
            ->with(['estudiante', 'materia'])
            ->orderBy('id')
            ->get();

        return MatriculaResource::collection($matriculas);
    }
}
