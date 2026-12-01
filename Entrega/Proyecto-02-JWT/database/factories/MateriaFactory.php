<?php

namespace Database\Factories;

use App\Models\Materia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Materia>
 */
class MateriaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => fake()->unique()->bothify('MAT-###'),
            'nombre' => fake()->unique()->words(3, true),
            'creditos' => fake()->numberBetween(1, 6),
        ];
    }
}
