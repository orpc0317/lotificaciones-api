<?php
/**
 * Employee API Controller
 * Handles all HTTP requests for employee operations
 */

namespace App\Controllers;

use App\Models\EmpleadoModel;
use App\Services\ResponseService;
use App\Services\EmpleadoService;
use Exception;

class EmpleadoController
{
    private $model;
    private $service;

    public function __construct()
    {
        $this->model = new EmpleadoModel();
        $this->service = new EmpleadoService();
    }

    /**
     * GET /api/empleados
     * Get all employees or paginated/filtered data
     */
    public function index()
    {
        try {
            // Check if server-side processing requested (DataTables format)
            $isServerSide = isset($_GET['draw']) || isset($_POST['draw']);
            
            if ($isServerSide) {
                // Merge GET and POST parameters
                $params = array_merge($_GET, $_POST);
                $result = $this->model->getServerSide($params);
                ResponseService::success($result);
            } else {
                // Simple list of all employees
                $empleados = $this->model->getAll();
                ResponseService::success($empleados);
            }
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/empleados/{id}
     * Get single employee by ID
     */
    public function show($id)
    {
        try {
            $empleado = $this->model->getById($id);
            
            if (!$empleado) {
                ResponseService::notFound('Empleado no encontrado');
            }
            
            // Enrich employee data with calculated fields
            $empleado = $this->service->enrichEmployeeData($empleado);
            
            ResponseService::success($empleado);
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/empleados
     * Create new employee
     */
    public function store()
    {
        try {
            // Get JSON input
            $input = $this->getJsonInput();
            
            // Validate employee data using service layer
            $validation = $this->service->validateEmployeeData($input, false);
            
            if (!$validation['valid']) {
                ResponseService::error('Validation failed', 422, $validation['errors']);
            }

            // Create employee
            $id = $this->model->create($input, $_FILES);
            
            if ($id) {
                $empleado = $this->model->getById($id);
                
                // Enrich employee data
                $empleado = $this->service->enrichEmployeeData($empleado);
                
                // Include warnings if any
                $message = 'Empleado creado exitosamente';
                if (!empty($validation['warnings'])) {
                    $empleado['warnings'] = $validation['warnings'];
                }
                
                ResponseService::created($empleado, $message);
            } else {
                ResponseService::error('No se pudo crear el empleado', 500);
            }
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/empleados/{id}
     * Update employee
     */
    public function update($id)
    {
        try {
            // Check if employee exists
            $empleado = $this->model->getById($id);
            if (!$empleado) {
                ResponseService::notFound('Empleado no encontrado');
            }

            // Get JSON input
            $input = $this->getJsonInput();
            $input['id'] = $id;

            // Validate employee data using service layer
            $validation = $this->service->validateEmployeeData($input, true);
            if (!$validation['valid']) {
                ResponseService::error('Validation failed', 422, $validation['errors']);
            }

            // Update employee
            $result = $this->model->update($input, $_FILES);
            
            if ($result) {
                $empleado = $this->model->getById($id);
                
                // Enrich employee data
                $empleado = $this->service->enrichEmployeeData($empleado);
                
                // Include warnings if any
                if (!empty($validation['warnings'])) {
                    $empleado['warnings'] = $validation['warnings'];
                }
                
                ResponseService::success($empleado, 'Empleado actualizado exitosamente');
            } else {
                ResponseService::error('No se pudo actualizar el empleado', 500);
            }
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/empleados/{id}
     * Delete employee
     */
    public function destroy($id)
    {
        try {
            // Check if employee exists
            $empleado = $this->model->getById($id);
            if (!$empleado) {
                ResponseService::notFound('Empleado no encontrado');
            }

            // Delete employee
            $result = $this->model->delete($id);
            
            if ($result) {
                ResponseService::success(null, 'Empleado eliminado exitosamente');
            } else {
                ResponseService::error('No se pudo eliminar el empleado', 500);
            }
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/empleados/{id}/upload
     * Upload employee photo
     */
    public function uploadPhoto($id)
    {
        try {
            // Check if employee exists
            $empleado = $this->model->getById($id);
            if (!$empleado) {
                ResponseService::notFound('Empleado no encontrado');
            }

            // Check if file was uploaded
            if (empty($_FILES['foto'])) {
                ResponseService::error('No se proporcionó ninguna imagen', 400);
            }

            // Update with new photo
            $data = [
                'id' => $id,
                'nombres' => $empleado['nombres'],
                'apellidos' => $empleado['apellidos'],
                'fecha_nacimiento' => $empleado['fecha_nacimiento'],
                'genero' => $empleado['genero'],
                'foto_actual' => $empleado['foto'] ?? null
            ];

            $result = $this->model->update($data, $_FILES);
            
            if ($result) {
                $empleado = $this->model->getById($id);
                ResponseService::success($empleado, 'Foto actualizada exitosamente');
            } else {
                ResponseService::error('No se pudo actualizar la foto', 500);
            }
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/empleados/puestos
     * Get list of positions
     */
    public function getPuestos()
    {
        try {
            $puestos = $this->model->getPuestos();
            ResponseService::success($puestos);
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/empleados/departamentos
     * Get list of departments
     */
    public function getDepartamentos()
    {
        try {
            $departamentos = $this->model->getDepartamentos();
            ResponseService::success($departamentos);
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/empleados/stats
     * Get employee statistics
     */
    public function getStats()
    {
        try {
            $stats = [
                'total' => $this->model->countAll(),
                'database' => $this->model->getDatabaseName()
            ];
            ResponseService::success($stats);
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/empleados/validate-age
     * Validate if employee can be hired based on age
     * Expects JSON: { "fecha_nacimiento": "YYYY-MM-DD", "tipo_contrato": "full-time", "parental_consent": false }
     */
    public function validateAge()
    {
        try {
            $input = $this->getJsonInput();
            
            if (empty($input['fecha_nacimiento'])) {
                ResponseService::error('fecha_nacimiento is required', 422);
            }
            
            $tipoContrato = $input['tipo_contrato'] ?? 'full-time';
            $parentalConsent = $input['parental_consent'] ?? false;
            
            $result = $this->service->validateEmployeeAge(
                $input['fecha_nacimiento'],
                $tipoContrato,
                $parentalConsent
            );
            
            ResponseService::success($result);
        } catch (Exception $e) {
            ResponseService::error($e->getMessage(), 500);
        }
    }

    // ==================== PRIVATE HELPER METHODS ====================

    /**
     * Get JSON input from request body
     */
    private function getJsonInput()
    {
        // For PUT/PATCH requests, parse input stream
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        // Fallback to POST data
        if (empty($data)) {
            $data = $_POST;
        }
        
        return $data ?: [];
    }

    /**
     * Validate employee data
     */
    private function validateEmployee($data, $isUpdate = false)
    {
        $errors = [];

        // Required fields for create
        if (!$isUpdate) {
            if (empty($data['nombres'])) {
                $errors['nombres'] = 'El nombre es requerido';
            }
            if (empty($data['apellidos'])) {
                $errors['apellidos'] = 'Los apellidos son requeridos';
            }
            if (empty($data['fecha_nacimiento'])) {
                $errors['fecha_nacimiento'] = 'La fecha de nacimiento es requerida';
            }
            if (empty($data['genero'])) {
                $errors['genero'] = 'El género es requerido';
            }
        }

        // Validate email format if provided
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'El formato del email no es válido';
        }

        // Validate fecha_nacimiento format if provided
        if (!empty($data['fecha_nacimiento'])) {
            $date = \DateTime::createFromFormat('Y-m-d', $data['fecha_nacimiento']);
            if (!$date || $date->format('Y-m-d') !== $data['fecha_nacimiento']) {
                $errors['fecha_nacimiento'] = 'El formato de la fecha debe ser YYYY-MM-DD';
            }
        }

        // Validate genero if provided
        if (!empty($data['genero']) && !in_array($data['genero'], ['M', 'F', 'Otro'])) {
            $errors['genero'] = 'El género debe ser M, F o Otro';
        }

        return $errors;
    }
}
