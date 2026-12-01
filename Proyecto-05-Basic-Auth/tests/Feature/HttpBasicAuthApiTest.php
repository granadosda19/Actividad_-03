<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HttpBasicAuthApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $plainPassword = 'Clave:Segura2026!';

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'persona5.basic',
            'email' => 'persona5@academica.test',
            'password' => $this->plainPassword,
        ]);
    }

    private function basicHeader(string $identifier, string $password): array
    {
        return [
            'Authorization' => 'Basic '.base64_encode($identifier.':'.$password),
            'Accept' => 'application/json',
        ];
    }

    public function test_public_status_endpoint_is_accessible_without_credentials(): void
    {
        $response = $this->getJson('/api/status');

        $response->assertOk()
            ->assertJson([
                'auth_mechanism' => 'HTTP Basic Authentication',
                'status' => 'ok',
            ]);
    }

    public function test_protected_endpoints_reject_requests_without_authorization_header(): void
    {
        $endpoints = [
            ['GET', '/api/me'],
            ['GET', '/api/estudiantes'],
            ['GET', '/api/estudiantes/1'],
            ['POST', '/api/estudiantes'],
            ['GET', '/api/materias'],
            ['GET', '/api/matriculas'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $response = $this->json($method, $uri);

            $response->assertUnauthorized()
                ->assertHeader('WWW-Authenticate', 'Basic realm="API Academica", charset="UTF-8"')
                ->assertJson([
                    'error' => 'unauthorized',
                ]);
        }
    }

    public function test_protected_route_rejects_non_basic_authorization_scheme(): void
    {
        $response = $this->getJson('/api/estudiantes', [
            'Authorization' => 'Bearer token-no-aplicable',
        ]);

        $response->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Basic realm="API Academica", charset="UTF-8"');
    }

    public function test_protected_route_rejects_malformed_basic_credentials(): void
    {
        $malformedHeaders = [
            'Basic',
            'Basic !!!no-es-base64!!!',
            'Basic '.base64_encode('usuario-sin-separador'),
            'Basic '.base64_encode(':solo-password'),
            'Basic '.base64_encode('solo-usuario:'),
        ];

        foreach ($malformedHeaders as $header) {
            $response = $this->getJson('/api/estudiantes', [
                'Authorization' => $header,
            ]);

            $response->assertBadRequest()
                ->assertJson([
                    'error' => 'bad_request',
                ]);
        }
    }

    public function test_protected_route_rejects_incorrect_password(): void
    {
        $response = $this->getJson(
            '/api/estudiantes',
            $this->basicHeader($this->user->email, 'ContrasenaIncorrecta')
        );

        $response->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Basic realm="API Academica", charset="UTF-8"')
            ->assertJson([
                'error' => 'unauthorized',
            ]);
    }

    public function test_me_returns_authenticated_user_with_email_and_hides_password(): void
    {
        $this->assertNotSame($this->plainPassword, $this->user->password);
        $this->assertTrue(Hash::check($this->plainPassword, $this->user->password));

        $response = $this->getJson(
            '/api/me',
            $this->basicHeader($this->user->email, $this->plainPassword)
        );

        $response->assertOk()
            ->assertJsonPath('data.id', $this->user->id)
            ->assertJsonPath('data.name', $this->user->name)
            ->assertJsonPath('data.email', $this->user->email)
            ->assertJsonPath('data.auth_mechanism', 'HTTP Basic Authentication')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_me_authenticates_using_username_and_password(): void
    {
        $response = $this->getJson(
            '/api/me',
            $this->basicHeader($this->user->name, $this->plainPassword)
        );

        $response->assertOk()
            ->assertJsonPath('data.email', $this->user->email);
    }

    public function test_authenticated_user_can_list_and_show_estudiantes_materias_and_matriculas(): void
    {
        $estudiante = Estudiante::factory()->create([
            'nombre' => 'Sofia',
            'apellidos' => 'Mendez Ruiz',
        ]);
        $materia = Materia::factory()->create([
            'codigo' => 'ITI-621',
            'nombre' => 'Tecnologias y Sistemas Web III',
            'creditos' => 4,
        ]);
        Matricula::factory()->create([
            'estudiante_id' => $estudiante->id,
            'materia_id' => $materia->id,
            'periodo' => '2026-III',
            'fecha_matricula' => '2026-08-20',
        ]);

        $headers = $this->basicHeader($this->user->email, $this->plainPassword);

        $this->getJson('/api/estudiantes', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Sofia');

        $this->getJson("/api/estudiantes/{$estudiante->id}", $headers)
            ->assertOk()
            ->assertJsonPath('data.id', $estudiante->id)
            ->assertJsonCount(1, 'data.matriculas');

        $this->getJson('/api/materias', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo', 'ITI-621');

        $this->getJson('/api/matriculas', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.estudiante.id', $estudiante->id)
            ->assertJsonPath('data.0.materia.id', $materia->id);
    }

    public function test_authenticated_user_can_create_estudiante_and_validation_errors_return_422(): void
    {
        $headers = $this->basicHeader($this->user->email, $this->plainPassword);

        $payload = [
            'nombre' => 'Lucia',
            'apellidos' => 'Fernandez Gomez',
            'correo' => 'lucia.fernandez@universidad.test',
            'identificacion' => '119990011',
            'fecha_nacimiento' => '2003-07-14',
        ];

        $this->postJson('/api/estudiantes', $payload, $headers)
            ->assertCreated()
            ->assertJsonPath('data.correo', 'lucia.fernandez@universidad.test');

        $this->assertDatabaseHas('estudiantes', [
            'identificacion' => '119990011',
        ]);

        // Duplicate correo & identificacion must fail with 422
        $this->postJson('/api/estudiantes', $payload, $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correo', 'identificacion']);
    }

    public function test_missing_estudiante_returns_404_json(): void
    {
        $headers = $this->basicHeader($this->user->email, $this->plainPassword);

        $this->getJson('/api/estudiantes/999999', $headers)
            ->assertNotFound();
    }
}

