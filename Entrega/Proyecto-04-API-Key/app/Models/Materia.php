<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Materia extends Model
{
    use HasFactory;

    protected $table = 'materias';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'creditos',
        'cupo_maximo',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'creditos' => 'integer',
            'cupo_maximo' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    public function estudiantes(): BelongsToMany
    {
        return $this->belongsToMany(Estudiante::class, 'matriculas')
            ->withPivot(['periodo', 'estado', 'fecha_matricula'])
            ->withTimestamps();
    }
}
