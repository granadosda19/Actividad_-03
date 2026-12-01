<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AcademicaApiTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['GET', '/api/estudiantes'])]
    #[TestWith(['GET', '/api/estudiantes/1'])]
    #[TestWith(['POST', '/api/estudiantes'])]
    #[TestWith(['GET', '/api/materias'])]
    #[TestWith(['GET', '/api/matriculas'])]
    public function test_rutas_academicas_requieren_autenticacion(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized();

        $this->withToken('1|token-invalido')
            ->json($method, $uri)
            ->assertUnauthorized();
    }

    public function test_usuario_autenticado_puede_listar_estudiantes(): void
    {
        $user = User::factory()->create();
        $estudiantes = Estudiante::factory()->count(3)->create();

        $token = $user->createToken('api-test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/estudiantes');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $estudiantes[0]->id)
            ->assertJsonPath('data.0.correo', $estudiantes[0]->correo);
    }

    public function test_usuario_autenticado_puede_consultar_un_estudiante_con_sus_matriculas(): void
    {
        $user = User::factory()->create();
        $estudiante = Estudiante::factory()->create();
        $materia = Materia::factory()->create(['codigo' => 'ITI-621']);
        Matricula::factory()->create([
            'estudiante_id' => $estudiante->id,
            'materia_id' => $materia->id,
            'periodo' => '2026-III',
        ]);

        $token = $user->createToken('api-test')->plainTextToken;

        $response = $this->withToken($token)->getJson("/api/estudiantes/{$estudiante->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $estudiante->id)
            ->assertJsonPath('data.identificacion', $estudiante->identificacion)
            ->assertJsonCount(1, 'data.matriculas')
            ->assertJsonPath('data.matriculas.0.materia.codigo', 'ITI-621');
    }

    public function test_consultar_estudiante_inexistente_devuelve_404(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/estudiantes/99999')
            ->assertNotFound();
    }

    public function test_usuario_autenticado_puede_registrar_un_estudiante(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-test')->plainTextToken;

        $payload = [
            'nombre' => 'Sofía',
            'apellidos' => 'Méndez Rojas',
            'correo' => 'sofia.mendez@estudiantes.test',
            'identificacion' => '501110222',
            'fecha_nacimiento' => '2003-08-14',
        ];

        $response = $this->withToken($token)->postJson('/api/estudiantes', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.nombre', 'Sofía')
            ->assertJsonPath('data.correo', 'sofia.mendez@estudiantes.test')
            ->assertJsonPath('data.identificacion', '501110222');

        $this->assertDatabaseHas('estudiantes', [
            'correo' => 'sofia.mendez@estudiantes.test',
            'identificacion' => '501110222',
        ]);
    }

    public function test_registrar_estudiante_falla_con_datos_invalidos_o_duplicados(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/estudiantes', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nombre',
                'apellidos',
                'correo',
                'identificacion',
                'fecha_nacimiento',
            ]);

        $existente = Estudiante::factory()->create();

        $this->withToken($token)
            ->postJson('/api/estudiantes', [
                'nombre' => 'Otro',
                'apellidos' => 'Estudiante',
                'correo' => $existente->correo,
                'identificacion' => $existente->identificacion,
                'fecha_nacimiento' => '2002-05-10',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correo', 'identificacion']);
    }

    public function test_usuario_autenticado_puede_listar_materias(): void
    {
        $user = User::factory()->create();
        Materia::factory()->count(2)->create();
        $token = $user->createToken('api-test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/materias');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'codigo', 'nombre', 'creditos', 'created_at', 'updated_at'],
                ],
            ]);
    }

    public function test_usuario_autenticado_puede_listar_matriculas(): void
    {
        $user = User::factory()->create();
        Matricula::factory()->count(2)->create();
        $token = $user->createToken('api-test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/matriculas');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'estudiante_id',
                        'materia_id',
                        'periodo',
                        'fecha_matricula',
                        'estudiante' => ['id', 'nombre', 'apellidos'],
                        'materia' => ['id', 'codigo', 'nombre'],
                    ],
                ],
            ]);
    }
}
