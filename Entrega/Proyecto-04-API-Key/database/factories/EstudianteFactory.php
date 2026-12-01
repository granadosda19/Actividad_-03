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
            'identificacion' => 'EST-2026-'.$this->faker->unique()->numerify('###'),
            'nombre' => $this->faker->firstName(),
            'apellidos' => $this->faker->lastName().' '.$this->faker->lastName(),
            'correo' => $this->faker->unique()->safeEmail(),
            'fecha_nacimiento' => $this->faker->dateTimeBetween('-26 years', '-18 years')->format('Y-m-d'),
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
