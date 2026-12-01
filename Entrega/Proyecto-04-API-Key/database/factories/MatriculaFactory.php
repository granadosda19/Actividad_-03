<?php

namespace Database\Factories;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Matricula>
 */
class MatriculaFactory extends Factory
{
    protected $model = Matricula::class;

    public function definition(): array
    {
        return [
            'estudiante_id' => Estudiante::factory(),
            'materia_id' => Materia::factory(),
            'periodo' => '2026-2',
            'estado' => $this->faker->randomElement(['activa', 'completada']),
            'fecha_matricula' => $this->faker->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
        ];
    }
}
