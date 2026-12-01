<?php

namespace Database\Factories;

use App\Models\Estudiante;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Estudiante>
 */
class EstudianteFactory extends Factory
{
    protected $model = Estudiante::class;

    public function definition(): array
    {
        return [
            'codigo' => 'EST-2026-'.$this->faker->unique()->numerify('###'),
            'nombre' => $this->faker->firstName(),
            'apellido' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'carrera' => $this->faker->randomElement([
                'Ingenieria de Sistemas',
                'Ingenieria de Software',
                'Ciencia de Datos',
                'Administracion de Empresas',
            ]),
            'semestre' => $this->faker->numberBetween(1, 10),
            'activo' => true,
        ];
    }
}
