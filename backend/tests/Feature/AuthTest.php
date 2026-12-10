<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_token_and_persists_user(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type', 'expires_in']]);

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    public function test_register_validation_errors(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/auth/register', [
            'name' => 'X',
            'email' => 'taken@example.com',
            'password' => 'short',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_with_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'member@example.com',
            'password' => 'password123',
        ])->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_login_with_wrong_password_returns_401(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'member@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401)->assertJsonPath('success', false);
    }

    public function test_me_requires_a_token(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_guest_gets_json_401_even_without_accept_header(): void
    {
        // The auth middleware redirects guests to a named "login" route that an
        // API-only app does not define; api/* must still answer a clean JSON 401.
        $this->get('/api/auth/me')->assertStatus(401)->assertJsonPath('success', false);
    }

    public function test_me_returns_authenticated_user(): void
    {
        $user = User::factory()->create();
        $token = (string) JWTAuth::fromUser($user);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_logout_invalidates_the_token(): void
    {
        $user = User::factory()->create();
        $token = (string) JWTAuth::fromUser($user);

        $this->withToken($token)->postJson('/api/auth/logout')->assertStatus(200);

        // In production every HTTP request boots a fresh app (and therefore a
        // fresh guard). Within one test the guard instance — including its
        // cached user — is reused, so forget the resolved guards to simulate
        // the next real request hitting the API.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/auth/me')->assertStatus(401);
    }
}
