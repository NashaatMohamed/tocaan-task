<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful registration.
     */
    public function test_user_can_register_successfully(): void
    {
        $payload = [
            'name'                  => 'John Doe',
            'email'                 => 'john@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'created_at',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'name'  => 'John Doe',
        ]);
    }

    /**
     * Test registration validation.
     */
    public function test_registration_fails_on_validation_errors(): void
    {
        // 1. Password mismatch
        $payload = [
            'name'                  => 'John Doe',
            'email'                 => 'john@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'different',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // 2. Duplicate email
        User::factory()->create(['email' => 'john@example.com']);
        $payload['password_confirmation'] = 'password123';

        $response = $this->postJson('/api/v1/auth/register', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test successful login.
     */
    public function test_user_can_login_successfully(): void
    {
        $user = User::factory()->create([
            'email'    => 'jane@example.com',
            'password' => bcrypt('password123'),
        ]);

        $payload = [
            'email'    => 'jane@example.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/v1/auth/login', $payload);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'created_at',
                    ],
                ],
            ]);
    }

    /**
     * Test login failure with bad credentials.
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'jane@example.com',
        ]);

        $payload = [
            'email'    => 'jane@example.com',
            'password' => 'wrong-password',
        ];

        $response = $this->postJson('/api/v1/auth/login', $payload);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthorized: Invalid credentials',
                'code'    => 'INVALID_CREDENTIALS',
            ]);
    }

    /**
     * Test me endpoint fetches current user details.
     */
    public function test_user_can_fetch_own_profile(): void
    {
        $user = User::factory()->create([
            'name'  => 'Test User',
            'email' => 'jane@example.com',
        ]);

        $token = auth()->login($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id'    => $user->id,
                    'name'  => 'Test User',
                    'email' => 'jane@example.com',
                ],
            ]);
    }

    /**
     * Test profile retrieval requires authentication.
     */
    public function test_profile_retrieval_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    /**
     * Test token refreshing.
     */
    public function test_token_can_be_refreshed(): void
    {
        $user = User::factory()->create();
        $token = auth()->login($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/refresh');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                ],
            ]);

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertNotEquals($token, $response->json('data.token'));
    }

    /**
     * Test successful logout.
     */
    public function test_user_can_logout_successfully(): void
    {
        $user = User::factory()->create();
        $token = auth()->login($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Successfully logged out',
            ]);

        // Attempting to access profile with the same token should now fail
        $profileResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me');

        $profileResponse->assertStatus(401);
    }
}
