<?php

namespace App\Controllers;

use App\Models\TrainingModel;
use App\Services\ResponseService;

/**
 * Training Controller
 * Handles API requests for employee training/courses
 */
class TrainingController
{
    private $model;

    public function __construct()
    {
        $this->model = new TrainingModel();
    }

    /**
     * Get all training records for an employee
     * GET /api/empleados/{id}/training
     * 
     * @param int $empleadoId
     */
    public function getByEmpleado($empleadoId)
    {
        try {
            $training = $this->model->getByEmpleado((int)$empleadoId);
            
            ResponseService::success($training, 'Training records retrieved successfully');
        } catch (\Exception $e) {
            ResponseService::error('Error retrieving training records: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Create a new training record
     * POST /api/empleados/{id}/training
     * 
     * @param int $empleadoId
     */
    public function create($empleadoId)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ResponseService::error('Invalid JSON input', 400);
                return;
            }
            
            // Validation
            if (empty($input['nombre'])) {
                ResponseService::error('Course name is required', 400, ['field' => 'nombre']);
                return;
            }
            
            if (empty($input['fecha'])) {
                ResponseService::error('Date is required', 400, ['field' => 'fecha']);
                return;
            }
            
            $result = $this->model->create((int)$empleadoId, $input);
            
            ResponseService::success($result, 'Training record created successfully', 201);
        } catch (\Exception $e) {
            ResponseService::error('Error creating training record: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Bulk update training records
     * PUT /api/empleados/{id}/training
     * 
     * @param int $empleadoId
     */
    public function bulkUpdate($empleadoId)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['training_data'])) {
                ResponseService::error('training_data field is required', 400);
                return;
            }
            
            $trainingData = $input['training_data'];
            
            if (!is_array($trainingData)) {
                ResponseService::error('training_data must be an array', 400);
                return;
            }
            
            $result = $this->model->bulkUpdate((int)$empleadoId, $trainingData);
            
            ResponseService::success($result, 'Training records updated successfully');
        } catch (\Exception $e) {
            ResponseService::error('Error updating training records: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update a single training record
     * PUT /api/empleados/{empleadoId}/training/{id}
     * 
     * @param int $empleadoId
     * @param int $id
     */
    public function update($empleadoId, $id)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ResponseService::error('Invalid JSON input', 400);
                return;
            }
            
            // Validation
            if (empty($input['nombre'])) {
                ResponseService::error('Course name is required', 400, ['field' => 'nombre']);
                return;
            }
            
            if (empty($input['fecha'])) {
                ResponseService::error('Date is required', 400, ['field' => 'fecha']);
                return;
            }
            
            $success = $this->model->update((int)$id, (int)$empleadoId, $input);
            
            if ($success) {
                $updated = $this->model->getById((int)$id, (int)$empleadoId);
                ResponseService::success($updated, 'Training record updated successfully');
            } else {
                ResponseService::error('Training record not found or not updated', 404);
            }
        } catch (\Exception $e) {
            ResponseService::error('Error updating training record: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete a training record
     * DELETE /api/empleados/{empleadoId}/training/{id}
     * 
     * @param int $empleadoId
     * @param int $id
     */
    public function delete($empleadoId, $id)
    {
        try {
            $success = $this->model->delete((int)$id, (int)$empleadoId);
            
            if ($success) {
                ResponseService::success(null, 'Training record deleted successfully');
            } else {
                ResponseService::error('Training record not found', 404);
            }
        } catch (\Exception $e) {
            ResponseService::error('Error deleting training record: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get a single training record
     * GET /api/empleados/{empleadoId}/training/{id}
     * 
     * @param int $empleadoId
     * @param int $id
     */
    public function getById($empleadoId, $id)
    {
        try {
            $training = $this->model->getById((int)$id, (int)$empleadoId);
            
            if ($training) {
                ResponseService::success($training, 'Training record retrieved successfully');
            } else {
                ResponseService::error('Training record not found', 404);
            }
        } catch (\Exception $e) {
            ResponseService::error('Error retrieving training record: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get training count for an employee
     * GET /api/empleados/{id}/training/count
     * 
     * @param int $empleadoId
     */
    public function count($empleadoId)
    {
        try {
            $count = $this->model->countByEmpleado((int)$empleadoId);
            
            ResponseService::success(['count' => $count], 'Training count retrieved successfully');
        } catch (\Exception $e) {
            ResponseService::error('Error counting training records: ' . $e->getMessage(), 500);
        }
    }
}
