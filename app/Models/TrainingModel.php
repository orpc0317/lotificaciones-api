<?php

namespace App\Models;

use Config\Database;
use PDO;

/**
 * Training Model
 * Handles training/courses data for employees
 */
class TrainingModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all training records for an employee
     * 
     * @param int $empleadoId
     * @return array
     */
    public function getByEmpleado($empleadoId)
    {
        $stmt = $this->db->prepare("
            SELECT 
                id,
                empleado_id,
                nombre_curso as nombre,
                fecha_aprobado as fecha,
                recursos_aprobados as recursos,
                comentarios,
                created_at,
                updated_at
            FROM empleado_capacitacion 
            WHERE empleado_id = :empleado_id 
            ORDER BY fecha_aprobado DESC
        ");
        
        $stmt->execute([':empleado_id' => $empleadoId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format numeric values
        foreach ($results as &$row) {
            $row['recursos'] = (float) $row['recursos'];
        }
        
        return $results;
    }

    /**
     * Create a new training record
     * 
     * @param int $empleadoId
     * @param array $data
     * @return array
     */
    public function create($empleadoId, $data)
    {
        $stmt = $this->db->prepare("
            INSERT INTO empleado_capacitacion 
            (empleado_id, nombre_curso, fecha_aprobado, recursos_aprobados, comentarios)
            VALUES (:empleado_id, :nombre_curso, :fecha_aprobado, :recursos_aprobados, :comentarios)
        ");
        
        $stmt->execute([
            ':empleado_id' => $empleadoId,
            ':nombre_curso' => $data['nombre'] ?? '',
            ':fecha_aprobado' => $data['fecha'] ?? null,
            ':recursos_aprobados' => $data['recursos'] ?? 0,
            ':comentarios' => !empty($data['comentarios']) ? $data['comentarios'] : null
        ]);
        
        $id = $this->db->lastInsertId();
        
        // Return the created record
        return [
            'id' => (int) $id,
            'empleado_id' => (int) $empleadoId,
            'nombre' => $data['nombre'] ?? '',
            'fecha' => $data['fecha'] ?? null,
            'recursos' => (float) ($data['recursos'] ?? 0),
            'comentarios' => $data['comentarios'] ?? null
        ];
    }

    /**
     * Bulk update training records for an employee
     * Deletes existing records and inserts new ones
     * 
     * @param int $empleadoId
     * @param array $trainingData Array of training records
     * @return array
     */
    public function bulkUpdate($empleadoId, $trainingData)
    {
        // Start transaction
        $this->db->beginTransaction();
        
        try {
            // Delete existing records
            $stmt = $this->db->prepare("DELETE FROM empleado_capacitacion WHERE empleado_id = :empleado_id");
            $stmt->execute([':empleado_id' => $empleadoId]);
            
            $insertedCount = 0;
            
            // Insert new records
            if (!empty($trainingData) && is_array($trainingData)) {
                $stmt = $this->db->prepare("
                    INSERT INTO empleado_capacitacion 
                    (empleado_id, nombre_curso, fecha_aprobado, recursos_aprobados, comentarios)
                    VALUES (:empleado_id, :nombre_curso, :fecha_aprobado, :recursos_aprobados, :comentarios)
                ");
                
                foreach ($trainingData as $training) {
                    // Skip invalid entries
                    if (empty($training['nombre']) || empty($training['fecha'])) {
                        continue;
                    }
                    
                    $stmt->execute([
                        ':empleado_id' => $empleadoId,
                        ':nombre_curso' => $training['nombre'],
                        ':fecha_aprobado' => $training['fecha'],
                        ':recursos_aprobados' => $training['recursos'] ?? 0,
                        ':comentarios' => !empty($training['comentarios']) ? $training['comentarios'] : null
                    ]);
                    
                    $insertedCount++;
                }
            }
            
            // Commit transaction
            $this->db->commit();
            
            return [
                'success' => true,
                'deleted' => true,
                'inserted' => $insertedCount,
                'message' => "Training records updated successfully"
            ];
            
        } catch (\Exception $e) {
            // Rollback on error
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Update a single training record
     * 
     * @param int $id
     * @param int $empleadoId
     * @param array $data
     * @return bool
     */
    public function update($id, $empleadoId, $data)
    {
        $stmt = $this->db->prepare("
            UPDATE empleado_capacitacion 
            SET 
                nombre_curso = :nombre_curso,
                fecha_aprobado = :fecha_aprobado,
                recursos_aprobados = :recursos_aprobados,
                comentarios = :comentarios
            WHERE id = :id AND empleado_id = :empleado_id
        ");
        
        $result = $stmt->execute([
            ':id' => $id,
            ':empleado_id' => $empleadoId,
            ':nombre_curso' => $data['nombre'] ?? '',
            ':fecha_aprobado' => $data['fecha'] ?? null,
            ':recursos_aprobados' => $data['recursos'] ?? 0,
            ':comentarios' => !empty($data['comentarios']) ? $data['comentarios'] : null
        ]);
        
        return $result && $stmt->rowCount() > 0;
    }

    /**
     * Delete a training record
     * 
     * @param int $id
     * @param int $empleadoId For security - ensure record belongs to employee
     * @return bool
     */
    public function delete($id, $empleadoId)
    {
        $stmt = $this->db->prepare("
            DELETE FROM empleado_capacitacion 
            WHERE id = :id AND empleado_id = :empleado_id
        ");
        
        $stmt->execute([
            ':id' => $id,
            ':empleado_id' => $empleadoId
        ]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Delete all training records for an employee
     * 
     * @param int $empleadoId
     * @return bool
     */
    public function deleteAllByEmpleado($empleadoId)
    {
        $stmt = $this->db->prepare("DELETE FROM empleado_capacitacion WHERE empleado_id = :empleado_id");
        $stmt->execute([':empleado_id' => $empleadoId]);
        
        return true;
    }

    /**
     * Get training record by ID
     * 
     * @param int $id
     * @param int $empleadoId Optional - for security check
     * @return array|null
     */
    public function getById($id, $empleadoId = null)
    {
        $sql = "
            SELECT 
                id,
                empleado_id,
                nombre_curso as nombre,
                fecha_aprobado as fecha,
                recursos_aprobados as recursos,
                comentarios,
                created_at,
                updated_at
            FROM empleado_capacitacion 
            WHERE id = :id
        ";
        
        $params = [':id' => $id];
        
        if ($empleadoId !== null) {
            $sql .= " AND empleado_id = :empleado_id";
            $params[':empleado_id'] = $empleadoId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $result['recursos'] = (float) $result['recursos'];
        }
        
        return $result ?: null;
    }

    /**
     * Count training records for an employee
     * 
     * @param int $empleadoId
     * @return int
     */
    public function countByEmpleado($empleadoId)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM empleado_capacitacion 
            WHERE empleado_id = :empleado_id
        ");
        
        $stmt->execute([':empleado_id' => $empleadoId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return (int) ($result['total'] ?? 0);
    }
}
