<?php

namespace Database\Seeders;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'name' => 'Administrador Académico',
            'email' => env('SEED_ADMIN_EMAIL', 'admin@academica.test'),
            'password' => env('SEED_ADMIN_PASSWORD', 'password'),
        ]);

        $estudiantes = Estudiante::factory(6)->create();
        $materias = Materia::factory(5)->create();

        foreach ($estudiantes as $index => $estudiante) {
            foreach ($materias->random(2 + ($index % 2)) as $materia) {
                Matricula::factory()->create([
                    'estudiante_id' => $estudiante->id,
                    'materia_id' => $materia->id,
                    'periodo' => '2026-1',
                ]);
            }
        }
    }
}
