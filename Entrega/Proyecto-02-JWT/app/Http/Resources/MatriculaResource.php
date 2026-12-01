<?php

namespace App\Http\Resources;

use App\Models\Matricula;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Matricula */
class MatriculaResource extends JsonResource
{
    /**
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
            'estudiante' => $this->whenLoaded('estudiante', fn (): array => [
                'id' => $this->estudiante->id,
                'nombre' => $this->estudiante->nombre,
                'apellidos' => $this->estudiante->apellidos,
            ]),
            'materia' => $this->whenLoaded('materia', fn (): array => [
                'id' => $this->materia->id,
                'codigo' => $this->materia->codigo,
                'nombre' => $this->materia->nombre,
                'creditos' => $this->materia->creditos,
            ]),
        ];
    }
}
