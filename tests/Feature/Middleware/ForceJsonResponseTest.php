<?php

declare(strict_types=1);

namespace Tests\Feature\Middleware;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForceJsonResponseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test protected endpoints return JSON unauthenticated errors without Accept header.
     */
    public function test_protected_routes_return_json_instead_of_redirecting_without_accept_header(): void
    {
        // Make standard HTTP request (simulating browser request omitting Accept header)
        $response = $this->call('GET', '/api/v1/auth/me', [], [], [], [
            'HTTP_ACCEPT' => 'text/html,application/xhtml+xml',
        ]);

        // Instead of redirecting to login page or home, it must return 401 JSON
        $response->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json');
    }

    /**
     * Test validation failures return JSON validation errors without Accept header.
     */
    public function test_validation_errors_return_json_without_accept_header(): void
    {
        $response = $this->call('POST', '/api/v1/auth/login', [], [], [], [
            'HTTP_ACCEPT' => 'text/html,application/xhtml+xml',
        ]);

        // Instead of redirecting back, it must return 422 JSON validation errors
        $response->assertStatus(422)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
