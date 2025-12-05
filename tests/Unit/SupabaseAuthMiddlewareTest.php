<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Http\Middleware\SupabaseAuthMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class SupabaseAuthMiddlewareTest extends TestCase
{
    /**
     * Test missing Authorization header returns 401
     */
    public function test_missing_authorization_header_returns_401()
    {
        $request = Request::create('/api/tasks', 'GET');
        $middleware = new SupabaseAuthMiddleware();

        $response = $middleware->handle($request, function () {
            return response()->json(['data' => 'success']);
        });

        $this->assertEquals(401, $response->status());
        $this->assertJson($response->getContent());
        $data = json_decode($response->getContent());
        $this->assertEquals('Unauthorized', $data->message);
    }

    /**
     * Test invalid Bearer token format returns 401
     */
    public function test_invalid_bearer_format_returns_401()
    {
        $request = Request::create('/api/tasks', 'GET');
        $request->headers->set('Authorization', 'InvalidBearerToken');

        $middleware = new SupabaseAuthMiddleware();
        $response = $middleware->handle($request, function () {
            return response()->json(['data' => 'success']);
        });

        $this->assertEquals(401, $response->status());
    }

    /**
     * Test malformed JWT returns 401
     */
    public function test_malformed_jwt_returns_401()
    {
        $request = Request::create('/api/tasks', 'GET');
        $request->headers->set('Authorization', 'Bearer invalid.malformed.token');

        $middleware = new SupabaseAuthMiddleware();
        $response = $middleware->handle($request, function () {
            return response()->json(['data' => 'success']);
        });

        $this->assertEquals(401, $response->status());
    }

    /**
     * Test valid request without auth returns 401
     */
    public function test_valid_request_without_valid_token_returns_401()
    {
        Http::fake([
            '*' => Http::response(['keys' => []], 200)
        ]);

        $request = Request::create('/api/tasks', 'GET');
        $request->headers->set('Authorization', 'Bearer '.base64_encode('header').'.'.base64_encode('payload').'.signature');

        $middleware = new SupabaseAuthMiddleware();
        $response = $middleware->handle($request, function () {
            return response()->json(['data' => 'success']);
        });

        $this->assertEquals(401, $response->status());
    }

    /**
     * Test empty Authorization header returns 401
     */
    public function test_empty_authorization_header_returns_401()
    {
        $request = Request::create('/api/tasks', 'GET');
        $request->headers->set('Authorization', '');

        $middleware = new SupabaseAuthMiddleware();
        $response = $middleware->handle($request, function () {
            return response()->json(['data' => 'success']);
        });

        $this->assertEquals(401, $response->status());
    }

    /**
     * Test Bearer token without space returns 401
     */
    public function test_bearer_without_space_returns_401()
    {
        $request = Request::create('/api/tasks', 'GET');
        $request->headers->set('Authorization', 'BearerInvalidToken');

        $middleware = new SupabaseAuthMiddleware();
        $response = $middleware->handle($request, function () {
            return response()->json(['data' => 'success']);
        });

        $this->assertEquals(401, $response->status());
    }
}
