<?php

namespace Database\Seeders;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AcademicoSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@academica.edu'],
            [
                'name' => 'Administrador Academico',
                'password' => Hash::make('AdminAcademica2026!'),
            ]
        );

        $materiasData = [
            [
                'codigo' => 'SIS-101',
                'nombre' => 'Arquitectura de Software',
                'descripcion' => 'Principios de diseno modular, APIs REST y patrones arquitectonicos.',
                'creditos' => 4,
                'cupo_maximo' => 35,
                'activa' => true,
            ],
            [
                'codigo' => 'SIS-204',
                'nombre' => 'Seguridad en Aplicaciones Web',
                'descripcion' => 'Autenticacion, autorizacion, OWASP Top 10 y gestion de credenciales.',
                'creditos' => 4,
                'cupo_maximo' => 30,
                'activa' => true,
            ],
            [
                'codigo' => 'SIS-302',
                'nombre' => 'Bases de Datos Avanzadas',
                'descripcion' => 'Modelado relacional, indices, transacciones y optimizacion de consultas.',
                'creditos' => 3,
                'cupo_maximo' => 30,
                'activa' => true,
            ],
            [
                'codigo' => 'SIS-405',
                'nombre' => 'Integracion de Servicios y APIs',
                'descripcion' => 'Consumo y exposicion de microservicios, API Keys, OAuth 2.0 y rate limiting.',
                'creditos' => 3,
                'cupo_maximo' => 25,
                'activa' => true,
            ],
            [
                'codigo' => 'MAT-110',
                'nombre' => 'Matematicas Discretas',
                'descripcion' => 'Logica proposicional, grafos, combinatoria y teoria de conjuntos.',
                'creditos' => 4,
                'cupo_maximo' => 40,
                'activa' => true,
            ],
        ];

        $materias = collect($materiasData)->map(
            fn (array $data) => Materia::updateOrCreate(['codigo' => $data['codigo']], $data)
        );

        $estudiantesData = [
            [
                'identificacion' => 'EST-2026-001',
                'nombre' => 'Laura',
                'apellidos' => 'Mendoza Rojas',
                'correo' => 'laura.mendoza@academica.edu',
                'fecha_nacimiento' => '2003-04-12',
                'carrera' => 'Ingenieria de Sistemas',
                'semestre' => 6,
                'activo' => true,
            ],
            [
                'identificacion' => 'EST-2026-002',
                'nombre' => 'Carlos',
                'apellidos' => 'Ramirez Solis',
                'correo' => 'carlos.ramirez@academica.edu',
                'fecha_nacimiento' => '2002-09-23',
                'carrera' => 'Ingenieria de Software',
                'semestre' => 7,
                'activo' => true,
            ],
            [
                'identificacion' => 'EST-2026-003',
                'nombre' => 'Valentina',
                'apellidos' => 'Torres Mora',
                'correo' => 'valentina.torres@academica.edu',
                'fecha_nacimiento' => '2004-01-17',
                'carrera' => 'Ciencia de Datos',
                'semestre' => 5,
                'activo' => true,
            ],
        ];

        $estudiantes = collect($estudiantesData)->map(
            fn (array $data) => Estudiante::updateOrCreate(['identificacion' => $data['identificacion']], $data)
        );

        $matriculasData = [
            [$estudiantes[0]->id, $materias[0]->id, '2026-2', 'activa', '2026-08-05'],
            [$estudiantes[0]->id, $materias[1]->id, '2026-2', 'activa', '2026-08-05'],
            [$estudiantes[1]->id, $materias[1]->id, '2026-2', 'activa', '2026-08-06'],
            [$estudiantes[1]->id, $materias[3]->id, '2026-2', 'activa', '2026-08-06'],
            [$estudiantes[2]->id, $materias[2]->id, '2026-2', 'activa', '2026-08-07'],
            [$estudiantes[2]->id, $materias[4]->id, '2026-2', 'completada', '2026-08-07'],
        ];

        foreach ($matriculasData as [$estudianteId, $materiaId, $periodo, $estado, $fecha]) {
            Matricula::updateOrCreate(
                [
                    'estudiante_id' => $estudianteId,
                    'materia_id' => $materiaId,
                    'periodo' => $periodo,
                ],
                [
                    'estado' => $estado,
                    'fecha_matricula' => $fecha,
                ]
            );
        }
    }
}
