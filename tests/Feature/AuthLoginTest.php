<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_200_with_a_bearer_token_and_logs_successful_login(): void
    {
        $user = User::factory()->create([
            'login' => 'coordinator',
            'password' => 'secure-password',
        ]);

        $response = $this->postJson('/api/login', [
            'login' => 'coordinator',
            'password' => 'secure-password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'expires_in',
                'user' => ['id', 'login'],
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.login', 'coordinator')
            ->assertJsonMissingPath('user.password');

        $this->assertCount(3, explode('.', $response->json('token')));
        $this->assertDatabaseHas('access_logs', [
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
        ]);
    }

    public function test_returns_401_and_does_not_log_an_invalid_password(): void
    {
        User::factory()->create([
            'login' => 'coordinator',
            'password' => 'secure-password',
        ]);

        $response = $this->postJson('/api/login', [
            'login' => 'coordinator',
            'password' => 'incorrect-password',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Usuário ou senha inválidos.');

        $this->assertDatabaseCount('access_logs', 0);
    }

    public function test_returns_422_with_messages_when_credentials_are_missing(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['login', 'password'])
            ->assertJsonPath('errors.login.0', 'Informe o login.')
            ->assertJsonPath('errors.password.0', 'Informe a senha.');
    }

    public function test_returns_401_and_does_not_log_when_the_mac_address_is_invalid(): void
    {
        config()->set('auth.mac_address.enabled', true);

        $user = User::factory()->create([
            'login' => 'coordinator',
            'password' => 'secure-password',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
        ]);

        $response = $this->withHeader('X-Trusted-Client-MAC', '00:11:22:33:44:55')
            ->postJson('/api/login', [
                'login' => 'coordinator',
                'password' => 'secure-password',
            ]);

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Endereço MAC inválido ou não verificado.');

        $this->assertDatabaseCount('access_logs', 0);
        $this->assertModelExists($user);
    }

    public function test_returns_401_when_the_mac_address_header_is_missing(): void
    {
        config()->set('auth.mac_address.enabled', true);

        $user = User::factory()->create([
            'login' => 'coordinator',
            'password' => 'secure-password',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
        ]);

        $response = $this->postJson('/api/login', [
            'login' => 'coordinator',
            'password' => 'secure-password',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Endereço MAC inválido ou não verificado.');

        $this->assertDatabaseCount('access_logs', 0);
        $this->assertModelExists($user);
    }

    public function test_accepts_a_normalized_mac_address_when_enforcement_is_enabled(): void
    {
        config()->set('auth.mac_address.enabled', true);

        $user = User::factory()->create([
            'login' => 'coordinator',
            'password' => 'secure-password',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
        ]);

        $response = $this->withHeader('X-Trusted-Client-MAC', 'aa-bb-cc-dd-ee-ff')
            ->postJson('/api/login', [
                'login' => 'coordinator',
                'password' => 'secure-password',
            ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->assertDatabaseHas('access_logs', ['user_id' => $user->id]);
    }

    public function test_allows_the_configured_local_react_origin_through_cors(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type',
        ])->options('/api/login');

        $response->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}
