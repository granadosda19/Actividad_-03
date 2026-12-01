<?php

namespace Database\Seeders;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AcademicaSeeder extends Seeder
{
    /**
     * Seed users, estudiantes, materias, and matriculas for testing.
     */
    public function run(): void
    {
        $demoPassword = (string) (env('SEED_DEMO_PASSWORD') ?: 'Academica2026!');

        User::updateOrCreate(
            ['email' => 'admin@academica.test'],
            [
                'name' => 'admin.academico',
                'password' => Hash::make($demoPassword),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'docente@academica.test'],
            [
                'name' => 'docente.consulta',
                'password' => Hash::make($demoPassword),
                'email_verified_at' => now(),
            ]
        );

        $estudiantes = collect([
            [
                'nombre' => 'Camila',
                'apellidos' => 'Mora Valverde',
                'correo' => 'camila.mora@universidad.test',
                'identificacion' => '118900101',
                'fecha_nacimiento' => '2003-04-15',
            ],
            [
                'nombre' => 'Mateo',
                'apellidos' => 'Rojas Solis',
                'correo' => 'mateo.rojas@universidad.test',
                'identificacion' => '207450202',
                'fecha_nacimiento' => '2002-09-22',
            ],
            [
                'nombre' => 'Valeria',
                'apellidos' => 'Castro Jimenez',
                'correo' => 'valeria.castro@universidad.test',
                'identificacion' => '305120303',
                'fecha_nacimiento' => '2004-01-11',
            ],
            [
                'nombre' => 'Diego',
                'apellidos' => 'Vargas Navarro',
                'correo' => 'diego.vargas@universidad.test',
                'identificacion' => '406330404',
                'fecha_nacimiento' => '2001-11-05',
            ],
        ])->map(fn (array $data) => Estudiante::updateOrCreate(
            ['identificacion' => $data['identificacion']],
            $data
        ));

        $materias = collect([
            [
                'codigo' => 'ITI-621',
                'nombre' => 'Tecnologias y Sistemas Web III',
                'creditos' => 4,
            ],
            [
                'codigo' => 'ITI-510',
                'nombre' => 'Seguridad de Aplicaciones',
                'creditos' => 4,
            ],
            [
                'codigo' => 'ITI-430',
                'nombre' => 'Bases de Datos Relacionales',
                'creditos' => 3,
            ],
            [
                'codigo' => 'ITI-320',
                'nombre' => 'Arquitectura de Software',
                'creditos' => 3,
            ],
        ])->map(fn (array $data) => Materia::updateOrCreate(
            ['codigo' => $data['codigo']],
            $data
        ));

        $matriculasData = [
            [$estudiantes[0]->id, $materias[0]->id, '2026-III', '2026-08-18'],
            [$estudiantes[0]->id, $materias[1]->id, '2026-III', '2026-08-18'],
            [$estudiantes[1]->id, $materias[0]->id, '2026-III', '2026-08-19'],
            [$estudiantes[2]->id, $materias[2]->id, '2026-III', '2026-08-20'],
            [$estudiantes[3]->id, $materias[3]->id, '2026-III', '2026-08-21'],
            [$estudiantes[1]->id, $materias[2]->id, '2026-III', '2026-08-21'],
        ];

        foreach ($matriculasData as [$estudianteId, $materiaId, $periodo, $fecha]) {
            Matricula::updateOrCreate(
                [
                    'estudiante_id' => $estudianteId,
                    'materia_id' => $materiaId,
                    'periodo' => $periodo,
                ],
                [
                    'fecha_matricula' => $fecha,
                ]
            );
        }
    }
}
