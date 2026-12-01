<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Providers\JWT\Lcobucci;

class JwtAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_signed_jwt_with_the_required_claims(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@academica.test',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user'])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonMissingPath('user.password');

        $payload = JWTAuth::setToken($response->json('access_token'))->getPayload();

        $this->assertSame((string) $user->id, (string) $payload->get('sub'));
        $this->assertNotNull($payload->get('iat'));
        $this->assertNotNull($payload->get('exp'));
        $this->assertNotNull($payload->get('jti'));
    }

    public function test_login_with_wrong_password_returns_401(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@academica.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'clave-incorrecta',
        ])->assertUnauthorized()->assertJson(['message' => 'Credenciales inválidas.']);
    }

    public function test_login_validates_payload(): void
    {
        $this->postJson('/api/login', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_me_returns_the_authenticated_user_without_password(): void
    {
        $token = $this->loginAndGetToken('admin@academica.test');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@academica.test')
            ->assertJsonMissingPath('user.password');
    }

    public function test_protected_route_without_authorization_header_returns_401(): void
    {
        $this->getJson('/api/estudiantes')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Token JWT no proporcionado.']);
    }

    public function test_tampered_token_is_rejected(): void
    {
        $token = $this->loginAndGetToken();
        $parts = explode('.', $token);
        $parts[2][0] = $parts[2][0] === 'A' ? 'B' : 'A';

        $this->withToken(implode('.', $parts))->getJson('/api/me')->assertUnauthorized();
    }

    public function test_token_signed_with_another_secret_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $token = JWTAuth::fromUser($user);

        config()->set('jwt.secret', 'secreto-diferente-para-firma-invalida-1234567890');
        foreach ([
            'tymon.jwt.secret',
            'tymon.jwt.provider.jwt',
            'tymon.jwt.provider.jwt.lcobucci',
            Lcobucci::class,
            'tymon.jwt.payload.factory',
            'tymon.jwt.manager',
            'tymon.jwt.blacklist',
            'tymon.jwt.auth',
            JWTAuth::class,
            'tymon.jwt',
        ] as $binding) {
            app()->forgetInstance($binding);
        }

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_expired_token_is_rejected(): void
    {
        $token = $this->loginAndGetToken();

        Carbon::setTestNow(Carbon::now('UTC')->addMinutes(61));

        try {
            $this->withToken($token)->getJson('/api/me')
                ->assertUnauthorized()
                ->assertJson(['message' => 'Token JWT expirado.']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $firstToken = $this->loginAndGetToken();
        $secondToken = $this->loginAndGetToken();

        $this->withToken($firstToken)->postJson('/api/logout')->assertOk();
        $this->withToken($firstToken)->getJson('/api/me')->assertUnauthorized();
        $this->withToken($secondToken)->getJson('/api/me')->assertOk();
    }

    public function test_refresh_returns_a_new_valid_token(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/refresh')->assertOk();

        $this->withToken($response->json('access_token'))->getJson('/api/me')->assertOk();
    }

    private function loginAndGetToken(?string $email = null): string
    {
        $attributes = ['password' => 'password'];

        if ($email !== null) {
            $attributes['email'] = $email;
        }

        $user = User::factory()->create($attributes);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk();

        return $response->json('access_token');
    }
}
