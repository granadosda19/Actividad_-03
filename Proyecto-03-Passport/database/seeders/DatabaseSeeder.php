<?php

namespace Database\Seeders;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'sujey@example.com'],
            [
                'name' => 'Sujey',
                'password' => Hash::make('123'),
            ]
        );

        $estudiante = Estudiante::query()->updateOrCreate(
            ['correo' => 'ana.rojas@example.com'],
            [
                'nombre' => 'Ana',
                'apellidos' => 'Rojas',
                'identificacion' => '1-1111-1111',
                'fecha_nacimiento' => '2002-05-10',
            ]
        );

        $materia = Materia::query()->updateOrCreate(
            ['codigo' => 'ITI-621'],
            [
                'nombre' => 'Tecnologías y Sistemas Web III',
                'creditos' => 4,
            ]
        );

        Materia::query()->updateOrCreate(
            ['codigo' => 'ITI-500'],
            [
                'nombre' => 'Bases de Datos',
                'creditos' => 3,
            ]
        );

        Matricula::query()->updateOrCreate(
            [
                'estudiante_id' => $estudiante->id,
                'materia_id' => $materia->id,
                'periodo' => '2026-I',
            ],
            [
                'fecha_matricula' => '2026-01-15',
            ]
        );
    }
}
