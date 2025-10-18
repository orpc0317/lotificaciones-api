<?php
/**
 * API Entry Point
 * Main index file that handles all API requests
 */

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', $_ENV['APP_DEBUG'] ?? '1');

// Set timezone
date_default_timezone_set('America/New_York');

// Require Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load middleware
use App\Middleware\CorsMiddleware;
use App\Middleware\AuthMiddleware;

// Handle CORS
CorsMiddleware::handle();

// Authenticate request (disabled for development)
// AuthMiddleware::handle();

// Load routes
$router = require_once __DIR__ . '/../routes/api.php';

// Dispatch the request
$router->dispatch();
