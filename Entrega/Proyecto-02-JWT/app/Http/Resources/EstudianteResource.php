<?php

namespace App\Http\Resources;

use App\Models\Estudiante;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Estudiante */
class EstudianteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'apellidos' => $this->apellidos,
            'correo' => $this->correo,
            'identificacion' => $this->identificacion,
            'fecha_nacimiento' => $this->fecha_nacimiento?->toDateString(),
            'matriculas' => MatriculaResource::collection($this->whenLoaded('matriculas')),
        ];
    }
}
