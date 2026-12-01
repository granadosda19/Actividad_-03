<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_token_for_every_academic_endpoint(): void
    {
        foreach (['/api/estudiantes', '/api/materias', '/api/matriculas'] as $uri) {
            $this->getJson($uri)->assertUnauthorized();
        }
    }

    public function test_lists_estudiantes_materias_and_matriculas(): void
    {
        $token = $this->loginAndGetToken();
        Estudiante::factory(2)->create();

        $this->withToken($token)->getJson('/api/estudiantes')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withToken($token)->getJson('/api/materias')->assertOk();
        $this->withToken($token)->getJson('/api/matriculas')->assertOk();
    }

    public function test_show_estudiante_returns_404_when_it_does_not_exist(): void
    {
        $token = $this->loginAndGetToken();

        $this->withToken($token)->getJson('/api/estudiantes/9999')->assertNotFound();
    }

    public function test_store_estudiante_validates_input_and_returns_201(): void
    {
        $token = $this->loginAndGetToken();

        $this->withToken($token)->postJson('/api/estudiantes', [])->assertUnprocessable();

        $response = $this->withToken($token)->postJson('/api/estudiantes', [
            'nombre' => 'Ana',
            'apellidos' => 'Pérez López',
            'correo' => 'ana.perez@academica.test',
            'identificacion' => 'ID-000001',
            'fecha_nacimiento' => '2002-05-14',
        ]);

        $response->assertCreated()->assertJsonPath('data.nombre', 'Ana');
        $this->assertDatabaseHas('estudiantes', ['correo' => 'ana.perez@academica.test']);
    }

    private function loginAndGetToken(): string
    {
        $user = User::factory()->create([
            'email' => 'admin@academica.test',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk();

        return $response->json('access_token');
    }
}
