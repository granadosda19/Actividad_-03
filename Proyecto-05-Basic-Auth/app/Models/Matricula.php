<?php

namespace App\Models;

use Database\Factories\MatriculaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['estudiante_id', 'materia_id', 'periodo', 'fecha_matricula'])]
class Matricula extends Model
{
    /** @use HasFactory<MatriculaFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_matricula' => 'date:Y-m-d',
        ];
    }

    /**
     * Get the estudiante that owns the matricula.
     */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    /**
     * Get the materia that owns the matricula.
     */
    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }
}

