<?php
/**
 * API Routes Definition
 * Defines all API endpoints and their handlers
 */

use App\Router;
use App\Controllers\EmpleadoController;

$router = new Router();

// ==================== EMPLOYEE ENDPOINTS ====================

// Validate employee age (MUST be before {id} routes)
$router->post('/api/empleados/validate-age', function() {
    $controller = new EmpleadoController();
    $controller->validateAge();
});

// Get all employees or filtered/paginated list
$router->get('/api/empleados', function() {
    $controller = new EmpleadoController();
    $controller->index();
});

// Get single employee by ID
$router->get('/api/empleados/{id}', function($id) {
    $controller = new EmpleadoController();
    $controller->show($id);
});

// Create new employee
$router->post('/api/empleados', function() {
    $controller = new EmpleadoController();
    $controller->store();
});

// Update employee
$router->put('/api/empleados/{id}', function($id) {
    $controller = new EmpleadoController();
    $controller->update($id);
});

// Delete employee
$router->delete('/api/empleados/{id}', function($id) {
    $controller = new EmpleadoController();
    $controller->destroy($id);
});

// Upload employee photo
$router->post('/api/empleados/{id}/upload', function($id) {
    $controller = new EmpleadoController();
    $controller->uploadPhoto($id);
});

// ==================== TRAINING ENDPOINTS ====================

use App\Controllers\TrainingController;

// Get training count for employee
$router->get('/api/empleados/{id}/training/count', function($id) {
    $controller = new TrainingController();
    $controller->count($id);
});

// Get all training records for employee
$router->get('/api/empleados/{id}/training', function($id) {
    $controller = new TrainingController();
    $controller->getByEmpleado($id);
});

// Get single training record
$router->get('/api/empleados/{empleadoId}/training/{id}', function($empleadoId, $id) {
    $controller = new TrainingController();
    $controller->getById($empleadoId, $id);
});

// Create training record
$router->post('/api/empleados/{id}/training', function($id) {
    $controller = new TrainingController();
    $controller->create($id);
});

// Bulk update training records (used when saving employee form)
$router->put('/api/empleados/{id}/training', function($id) {
    $controller = new TrainingController();
    $controller->bulkUpdate($id);
});

// Update single training record
$router->put('/api/empleados/{empleadoId}/training/{id}', function($empleadoId, $id) {
    $controller = new TrainingController();
    $controller->update($empleadoId, $id);
});

// Delete training record
$router->delete('/api/empleados/{empleadoId}/training/{id}', function($empleadoId, $id) {
    $controller = new TrainingController();
    $controller->delete($empleadoId, $id);
});

// ==================== REFERENCE DATA ENDPOINTS ====================

// Get list of positions
$router->get('/api/puestos', function() {
    $controller = new EmpleadoController();
    $controller->getPuestos();
});

// Get list of departments
$router->get('/api/departamentos', function() {
    $controller = new EmpleadoController();
    $controller->getDepartamentos();
});

// ==================== UTILITY ENDPOINTS ====================

// Get statistics
$router->get('/api/stats', function() {
    $controller = new EmpleadoController();
    $controller->getStats();
});

// API health check
$router->get('/api/health', function() {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'API is running',
        'version' => $_ENV['API_VERSION'] ?? 'v1',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});

// API documentation endpoint
$router->get('/api', function() {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Lotificaciones Employee Management API',
        'version' => $_ENV['API_VERSION'] ?? 'v1',
        'endpoints' => [
            'GET /api/health' => 'Health check',
            'GET /api/stats' => 'Get statistics',
            'GET /api/empleados' => 'Get all employees',
            'GET /api/empleados/{id}' => 'Get employee by ID',
            'POST /api/empleados' => 'Create new employee',
            'PUT /api/empleados/{id}' => 'Update employee',
            'DELETE /api/empleados/{id}' => 'Delete employee',
            'POST /api/empleados/{id}/upload' => 'Upload employee photo',
            'GET /api/puestos' => 'Get positions list',
            'GET /api/departamentos' => 'Get departments list'
        ]
    ], JSON_PRETTY_PRINT);
});

return $router;
