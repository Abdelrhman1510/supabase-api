<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Setup for each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Set test environment variables
        config([
            'services.supabase.url' => 'https://test-project.supabase.co',
            'services.supabase.service_role_key' => 'test-service-role-key',
            'services.supabase.jwks_url' => 'https://test-project.supabase.co/auth/v1/.well-known/jwks.json',
            'services.supabase.bucket' => 'attachments',
        ]);
    }

    /**
     * Helper to create valid JWT mock token
     */
    protected function createMockJWT($userId = '550e8400-e29b-41d4-a716-446655440000', $email = 'test@example.com')
    {
        return json_encode([
            'sub' => $userId,
            'email' => $email,
            'email_confirmed_at' => now()->toIso8601String(),
            'iat' => time(),
            'exp' => time() + 3600,
            'aud' => 'authenticated',
            'role' => 'authenticated'
        ]);
    }

    /**
     * Helper to create expired JWT token
     */
    protected function createExpiredJWT($userId = '550e8400-e29b-41d4-a716-446655440000')
    {
        return json_encode([
            'sub' => $userId,
            'email' => 'test@example.com',
            'iat' => time() - 7200,
            'exp' => time() - 3600, // Expired 1 hour ago
            'aud' => 'authenticated'
        ]);
    }
}
