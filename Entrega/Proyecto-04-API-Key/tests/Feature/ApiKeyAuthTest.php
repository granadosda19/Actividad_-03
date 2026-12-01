<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeyAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_is_public(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'service' => 'api-academica-apikey',
                'status' => 'ok',
            ]);
    }

    public function test_rejects_request_without_api_key_with_401(): void
    {
        $response = $this->getJson('/api/materias');

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'error_code' => 'API_KEY_MISSING',
            ]);
    }

    public function test_rejects_request_with_invalid_api_key_with_401(): void
    {
        $response = $this->withHeader('X-API-Key', 'ak_live_clave_invalida_de_prueba')
            ->getJson('/api/materias');

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'error_code' => 'API_KEY_INVALID',
            ]);
    }

    public function test_rejects_request_with_deactivated_api_key_with_403(): void
    {
        $created = ApiClient::createWithKey('App Desactivada', 'Cliente inactivo', false);

        $response = $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson('/api/materias');

        $response->assertForbidden()
            ->assertJson([
                'success' => false,
                'error_code' => 'API_KEY_INACTIVE',
            ]);
    }

    public function test_allows_valid_api_key_to_list_and_view_materias(): void
    {
        $created = ApiClient::createWithKey('App Academica');
        $materia = Materia::factory()->create([
            'codigo' => 'SIS-101',
            'nombre' => 'Arquitectura de Software',
        ]);

        $listResponse = $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson('/api/materias');

        $listResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.codigo', 'SIS-101');

        $detailResponse = $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson("/api/materias/{$materia->id}");

        $detailResponse->assertOk()
            ->assertJsonPath('data.id', $materia->id)
            ->assertJsonPath('data.nombre', 'Arquitectura de Software');
    }

    public function test_returns_404_when_materia_or_estudiante_does_not_exist(): void
    {
        $created = ApiClient::createWithKey('App Consultas');

        $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson('/api/materias/9999')
            ->assertNotFound()
            ->assertJsonPath('error_code', 'MATERIA_NOT_FOUND');

        $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson('/api/estudiantes/9999')
            ->assertNotFound()
            ->assertJsonPath('error_code', 'ESTUDIANTE_NOT_FOUND');
    }

    public function test_allows_valid_api_key_to_query_and_create_estudiantes_and_matriculas(): void
    {
        $created = ApiClient::createWithKey('Portal Estudiantil');
        $materia = Materia::factory()->create();
        $estudiante = Estudiante::factory()->create();
        Matricula::factory()->create([
            'estudiante_id' => $estudiante->id,
            'materia_id' => $materia->id,
            'periodo' => '2026-2',
        ]);

        $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson('/api/estudiantes')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson("/api/estudiantes/{$estudiante->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $estudiante->id);

        $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson('/api/matriculas')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $createResponse = $this->withHeader('X-API-Key', $created['plain_key'])
            ->postJson('/api/estudiantes', [
                'codigo' => 'EST-2026-900',
                'nombre' => 'Mateo',
                'apellido' => 'Silva',
                'email' => 'mateo.silva@academica.edu',
                'carrera' => 'Ingenieria de Sistemas',
                'semestre' => 4,
            ]);

        $createResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.codigo', 'EST-2026-900');
    }

    public function test_returns_422_on_invalid_estudiante_payload(): void
    {
        $created = ApiClient::createWithKey('App Validacion');

        $response = $this->withHeader('X-API-Key', $created['plain_key'])
            ->postJson('/api/estudiantes', [
                'codigo' => '',
                'email' => 'correo-invalido',
                'semestre' => 25,
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['codigo', 'nombre', 'apellido', 'email', 'carrera', 'semestre']]);
    }

    public function test_cliente_endpoint_never_exposes_key_hash_or_plain_key(): void
    {
        $created = ApiClient::createWithKey('Servicio Auditoria');

        $response = $this->withHeader('X-API-Key', $created['plain_key'])
            ->getJson('/api/cliente');

        $response->assertOk()
            ->assertJsonPath('data.name', 'Servicio Auditoria')
            ->assertJsonPath('data.identifies', 'application')
            ->assertJsonMissing(['key_hash' => $created['client']->key_hash])
            ->assertDontSee($created['plain_key'])
            ->assertDontSee($created['client']->key_hash);
    }

    public function test_deactivating_client_immediately_revokes_access(): void
    {
        $created = ApiClient::createWithKey('Servicio Temporal');
        $key = $created['plain_key'];

        $this->withHeader('X-API-Key', $key)
            ->getJson('/api/materias')
            ->assertOk();

        $this->artisan('api-client:deactivate', ['id' => $created['client']->id])
            ->assertSuccessful();

        $this->withHeader('X-API-Key', $key)
            ->getJson('/api/materias')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'API_KEY_INACTIVE');
    }

    public function test_artisan_commands_create_and_list_api_clients(): void
    {
        $this->artisan('api-client:create', [
            'name' => 'App Movil Campus',
            '--description' => 'Aplicacion movil para consulta de materias',
        ])->assertSuccessful();

        $this->assertDatabaseHas('api_clients', [
            'name' => 'App Movil Campus',
            'active' => true,
        ]);

        $this->artisan('api-client:list')
            ->expectsOutputToContain('App Movil Campus')
            ->assertSuccessful();
    }
}
