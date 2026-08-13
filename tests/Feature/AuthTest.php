<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Raihan', 'email' => 'raihan@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);
        $response->assertCreated()->assertJsonPath('data.user.email', 'raihan@example.com')->assertJsonStructure(['data' => ['token']]);
        $this->assertDatabaseHas('users', ['email' => 'raihan@example.com']);
    }

    public function test_duplicate_email_registration_is_rejected(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->postJson('/api/auth/register', [
            'name' => 'Other', 'email' => 'taken@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_user_can_login(): void
    {
        User::factory()->create(['email' => 'user@example.com', 'password' => 'password123']);
        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => 'password123'])
            ->assertOk()->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'user@example.com', 'password' => 'password123']);
        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => 'wrong-password'])
            ->assertUnauthorized()->assertJson(['message' => 'Invalid credentials.']);
    }

    public function test_unauthenticated_user_cannot_access_me(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_authenticated_user_can_access_me(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_authenticated_user_can_logout_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');
        $this->withToken($token->plainTextToken)->postJson('/api/auth/logout')
            ->assertOk()->assertJson(['message' => 'Logged out successfully.']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
