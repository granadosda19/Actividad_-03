<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatriculaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estudiante_id' => $this->estudiante_id,
            'materia_id' => $this->materia_id,
            'periodo' => $this->periodo,
            'fecha_matricula' => $this->fecha_matricula?->toDateString(),
            'estudiante' => EstudianteResource::make($this->whenLoaded('estudiante')),
            'materia' => MateriaResource::make($this->whenLoaded('materia')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
