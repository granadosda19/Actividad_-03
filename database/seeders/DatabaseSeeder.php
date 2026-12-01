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

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@academica.test'],
            [
                'name' => 'Administrador Académico',
                'password' => 'Secret123!',
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'usuario@academica.test'],
            [
                'name' => 'Juan Pérez',
                'password' => 'Secret123!',
                'email_verified_at' => now(),
            ],
        );

        $estudiantes = collect([
            [
                'nombre' => 'Juan',
                'apellidos' => 'Pérez Mora',
                'correo' => 'juan.perez@estudiantes.test',
                'identificacion' => '101230456',
                'fecha_nacimiento' => '2003-04-15',
            ],
            [
                'nombre' => 'María',
                'apellidos' => 'Rodríguez Castro',
                'correo' => 'maria.rodriguez@estudiantes.test',
                'identificacion' => '204560789',
                'fecha_nacimiento' => '2002-09-22',
            ],
            [
                'nombre' => 'Carlos',
                'apellidos' => 'Solís Vargas',
                'correo' => 'carlos.solis@estudiantes.test',
                'identificacion' => '307890123',
                'fecha_nacimiento' => '2004-01-10',
            ],
        ])->map(fn (array $data) => Estudiante::query()->firstOrCreate(
            ['identificacion' => $data['identificacion']],
            $data,
        ));

        $materias = collect([
            [
                'codigo' => 'ITI-621',
                'nombre' => 'Tecnologías y Sistemas Web III',
                'creditos' => 4,
            ],
            [
                'codigo' => 'ITI-510',
                'nombre' => 'Bases de Datos Avanzadas',
                'creditos' => 4,
            ],
            [
                'codigo' => 'ITI-415',
                'nombre' => 'Ingeniería de Software II',
                'creditos' => 3,
            ],
        ])->map(fn (array $data) => Materia::query()->firstOrCreate(
            ['codigo' => $data['codigo']],
            $data,
        ));

        $matriculasData = [
            ['estudiante' => $estudiantes[0], 'materia' => $materias[0], 'periodo' => '2026-III', 'fecha_matricula' => '2026-09-01'],
            ['estudiante' => $estudiantes[0], 'materia' => $materias[1], 'periodo' => '2026-III', 'fecha_matricula' => '2026-09-01'],
            ['estudiante' => $estudiantes[1], 'materia' => $materias[0], 'periodo' => '2026-III', 'fecha_matricula' => '2026-09-02'],
            ['estudiante' => $estudiantes[2], 'materia' => $materias[2], 'periodo' => '2026-III', 'fecha_matricula' => '2026-09-03'],
        ];

        foreach ($matriculasData as $item) {
            Matricula::query()->firstOrCreate(
                [
                    'estudiante_id' => $item['estudiante']->id,
                    'materia_id' => $item['materia']->id,
                    'periodo' => $item['periodo'],
                ],
                ['fecha_matricula' => $item['fecha_matricula']],
            );
        }
    }
}
