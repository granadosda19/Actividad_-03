<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MateriaResource;
use App\Models\Materia;
use Illuminate\Http\JsonResponse;

class MateriaController extends Controller
{
    public function index(): JsonResponse
    {
        return MateriaResource::collection(Materia::query()->latest()->get())->response();
    }
}
