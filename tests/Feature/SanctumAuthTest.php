<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SanctumAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_puede_iniciar_sesion_con_credenciales_correctas(): void
    {
        $user = User::factory()->create([
            'email' => 'docente@academica.test',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'docente@academica.test',
            'password' => 'Secret123!',
            'token_name' => 'postman-test',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'token_type',
                'token',
                'user' => ['id', 'name', 'email', 'created_at', 'updated_at'],
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonMissingPath('user.password');

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
            'name' => 'postman-test',
        ]);
    }

    public function test_inicio_de_sesion_falla_con_contrasena_incorrecta(): void
    {
        User::factory()->create([
            'email' => 'docente@academica.test',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'docente@academica.test',
            'password' => 'ClaveIncorrecta',
        ]);

        $response->assertUnauthorized()
            ->assertJson([
                'message' => 'Credenciales incorrectas.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inicio_de_sesion_falla_con_datos_invalidos(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'no-es-un-correo',
            'password' => '',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_puede_consultar_me_con_token_valido(): void
    {
        $user = User::factory()->create([
            'name' => 'Ana Gómez',
            'email' => 'ana@academica.test',
        ]);

        $token = $user->createToken('test-me')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/me');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Ana Gómez')
            ->assertJsonPath('data.email', 'ana@academica.test')
            ->assertJsonMissingPath('data.password');
    }

    public function test_no_puede_consultar_me_sin_token_o_con_token_invalido(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();

        $this->withToken('999|token-falso-invalido')
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_cerrar_sesion_revoca_el_token_actual_y_deja_de_funcionar(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('token-unico')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJson([
                'message' => 'Sesión cerrada correctamente.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/estudiantes')->assertUnauthorized();
    }

    public function test_revocar_token_actual_mantiene_activos_otros_tokens_del_mismo_usuario(): void
    {
        $user = User::factory()->create([
            'email' => 'multi@academica.test',
            'password' => Hash::make('Secret123!'),
        ]);

        $login1 = $this->postJson('/api/login', [
            'email' => 'multi@academica.test',
            'password' => 'Secret123!',
            'token_name' => 'dispositivo-1',
        ]);
        $token1 = $login1->json('token');

        $login2 = $this->postJson('/api/login', [
            'email' => 'multi@academica.test',
            'password' => 'Secret123!',
            'token_name' => 'dispositivo-2',
        ]);
        $token2 = $login2->json('token');

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->withToken($token1)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'dispositivo-2',
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($token1)->getJson('/api/estudiantes')->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->withToken($token2)->getJson('/api/estudiantes')->assertOk();
    }

    public function test_token_expirado_es_rechazado(): void
    {
        config(['sanctum.expiration' => 10]);

        $user = User::factory()->create();
        $token = $user->createToken('token-temporal')->plainTextToken;

        $this->travel(11)->minutes();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }
}
