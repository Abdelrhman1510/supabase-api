<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Http;
use phpseclib3\Crypt\RSA;
use Exception;

class SupabaseAuthMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            // Extract bearer token from Authorization header
            $authHeader = $request->header('Authorization');

            if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $token = substr($authHeader, 7);

            // Verify JWT using JWKS
            $decoded = $this->verifyJWT($token);

            // Extract user info from token
            $request->supabaseUserId = $decoded->sub;
            $request->supabaseUser = $decoded;

            return $next($request);
        } catch (Exception $e) {
            \Log::debug('Auth error: ' . $e->getMessage());
            return response()->json(['message' => 'Unauthorized'], 401);
        }
    }

    /**
     * Verify JWT token using Supabase JWKS
     */
    private function verifyJWT(string $token): object
    {
        try {
            // Decode token header to get kid (key id)
            $tokenParts = explode('.', $token);
            if (count($tokenParts) !== 3) {
                throw new Exception('Invalid token format');
            }

            $header = json_decode(
                base64_decode(strtr($tokenParts[0], '-_', '+/'))
            );

            if (!isset($header->kid)) {
                throw new Exception('Missing kid in token header');
            }

            // Fetch JWKS from Supabase
            $jwks = $this->getJWKS();

            // Find the key matching the kid
            $key = null;
            foreach ($jwks['keys'] as $jwk) {
                if ($jwk['kid'] === $header->kid) {
                    $key = $jwk;
                    break;
                }
            }

            if (!$key) {
                throw new Exception('Key not found in JWKS');
            }

            // Convert JWK to PEM format
            $publicKey = $this->jwkToPem($key);

            // Verify and decode JWT
            $decoded = JWT::decode($token, new Key($publicKey, 'RS256'));

            return $decoded;
        } catch (Exception $e) {
            throw new Exception('JWT verification failed: ' . $e->getMessage());
        }
    }

    /**
     * Fetch JWKS from Supabase
     */
    private function getJWKS(): array
    {
        $jwksUrl = config('services.supabase.jwks_url');

        if (!$jwksUrl) {
            throw new Exception('SUPABASE_JWKS_URL not configured');
        }

        // Cache JWKS for 1 hour
        $cacheKey = 'supabase_jwks';
        $cached = cache()->get($cacheKey);

        if ($cached) {
            return $cached;
        }

        try {
            $response = Http::get($jwksUrl);

            if (!$response->successful()) {
                throw new Exception('Failed to fetch JWKS from Supabase');
            }

            $jwks = $response->json();
            cache()->put($cacheKey, $jwks, 3600); // 1 hour

            return $jwks;
        } catch (Exception $e) {
            throw new Exception('Error fetching JWKS: ' . $e->getMessage());
        }
    }

    /**
     * Convert JWK (JSON Web Key) to PEM format using phpseclib3
     */
    private function jwkToPem(array $jwk): string
    {
        try {
            if (!isset($jwk['kty']) || $jwk['kty'] !== 'RSA') {
                throw new Exception('Only RSA keys are supported');
            }

            // Decode base64url values
            $n = $this->base64urlDecode($jwk['n']);
            $e = $this->base64urlDecode($jwk['e']);

            // Create RSA public key using phpseclib3
            $rsa = RSA::loadFormat('PKCS8', '')
                ->withModulus(new \phpseclib3\Math\BigInteger($n, 256))
                ->withPublicExponent(new \phpseclib3\Math\BigInteger($e, 256));

            // Export as PEM
            return $rsa->toString('PKCS8');
        } catch (Exception $e) {
            throw new Exception('Failed to convert JWK to PEM: ' . $e->getMessage());
        }
    }

    /**
     * Base64url decode
     */
    private function base64urlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $input .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($input, '-_', '+/'));
    }
}
