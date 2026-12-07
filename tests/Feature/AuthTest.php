<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthTest extends \Tests\TestCase
{
    public function test_can_authenticate_and_receive_token(): void
    {
        User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['user', 'token', 'expires_at']);
        $response->assertJson(['user' => ['email' => 'user@example.com']]);
    }

    public function test_rejects_invalid_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'unknown@example.com',
            'password' => 'wrong',
        ]);

        $response->assertStatus(422);
    }

    public function test_returns_authenticated_user_profile(): void
    {
        $user = User::create([
            'name' => 'Me',
            'email' => 'me@example.com',
            'password' => Hash::make('password123'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'me@example.com',
            'password' => 'password123',
        ]);
        $token = $login->json('token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/auth/me');

        $response->assertStatus(200);
        $response->assertJson(['email' => 'me@example.com', 'id' => $user->id]);
    }

    public function test_rejects_a_bearer_token_that_does_not_match_an_active_token(): void
    {
        User::create([
            'name' => 'Token Owner',
            'email' => 'token-owner@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'token-owner@example.com',
            'password' => 'password123',
        ])->assertOk();

        $response = $this->withHeader('Authorization', 'Bearer invalid-token')
            ->getJson('/api/auth/me');

        $response->assertUnauthorized();
    }

    public function test_can_log_out(): void
    {
        User::create([
            'name' => 'Out',
            'email' => 'out@example.com',
            'password' => Hash::make('password123'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'out@example.com',
            'password' => 'password123',
        ]);
        $token = $login->json('token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/auth/logout');

        $response->assertStatus(200);
    }
}

