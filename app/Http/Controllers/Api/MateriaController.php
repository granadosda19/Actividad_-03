<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MateriaResource;
use App\Models\Materia;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MateriaController extends Controller
{
    /**
     * Lista todas las materias disponibles.
     */
    public function index(): AnonymousResourceCollection
    {
        $materias = Materia::query()
            ->orderBy('id')
            ->get();

        return MateriaResource::collection($materias);
    }
}
