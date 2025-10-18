<?php
/**
 * Authentication Middleware
 * Validates API Key or JWT token
 */

namespace App\Middleware;

class AuthMiddleware
{
    public static function handle()
    {
        // Check for API Key in header
        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? null;
        
        if ($apiKey && $apiKey === $_ENV['API_KEY']) {
            return true;
        }

        // Check for Bearer token
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
            // TODO: Implement JWT validation
            return self::validateJWT($token);
        }

        // For development, allow requests without auth
        if (($_ENV['APP_ENV'] ?? 'production') === 'development') {
            return true;
        }

        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'Unauthorized',
            'message' => 'Valid API key or token required'
        ]);
        exit;
    }

    private static function validateJWT($token)
    {
        // Basic JWT validation (implement proper JWT library in production)
        return !empty($token);
    }
}
