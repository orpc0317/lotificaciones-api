<?php
/**
 * Employee Model for API
 * Handles all database operations for employees
 * Migrated from lotificaciones frontend project
 */

namespace App\Models;

use Config\Database;
use Exception;

class EmpleadoModel
{
    private $db;
    private $uploadPath;
    private $thumbPath;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        // Point to the shared uploads folder in the frontend project
        $this->uploadPath = dirname(__DIR__, 3) . '/lotificaciones/public/uploads/';
        $this->thumbPath = dirname(__DIR__, 3) . '/lotificaciones/public/uploads/thumbs/';
        
        // Ensure upload directories exist
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
        }
        if (!is_dir($this->thumbPath)) {
            mkdir($this->thumbPath, 0755, true);
        }
    }

    /**
     * Get all employees with related data
     */
    public function getAll()
    {
        $stmt = $this->db->query("
            SELECT e.*, 
                   p.nombre as puesto_nombre, 
                   d.nombre as departamento_nombre 
            FROM empleados e 
            LEFT JOIN puestos p ON e.puesto_id = p.id 
            LEFT JOIN departamentos d ON e.departamento_id = d.id 
            ORDER BY e.id DESC
        ");
        
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        // Add thumbnail paths
        foreach ($rows as &$r) {
            $r['thumbnail'] = $this->getThumbnailPath($r['foto'] ?? null);
        }
        
        return $rows;
    }

    /**
     * Get paginated data for server-side DataTables processing
     */
    public function getServerSide($params = [])
    {
        $start = isset($params['start']) ? (int)$params['start'] : 0;
        $length = isset($params['length']) ? (int)$params['length'] : 10;
        $searchValue = isset($params['search']['value']) ? trim($params['search']['value']) : '';
        $orderColumnIndex = isset($params['order'][0]['column']) ? (int)$params['order'][0]['column'] : 0;
        $orderDir = isset($params['order'][0]['dir']) && $params['order'][0]['dir'] === 'asc' ? 'ASC' : 'DESC';

        // Extract filter parameters
        $filterId = isset($params['filter_id']) && $params['filter_id'] !== '' ? (int)$params['filter_id'] : null;
        $filterNombres = isset($params['filter_nombres']) && $params['filter_nombres'] !== '' ? trim($params['filter_nombres']) : '';
        $filterApellidos = isset($params['filter_apellidos']) && $params['filter_apellidos'] !== '' ? trim($params['filter_apellidos']) : '';
        $filterGenero = isset($params['filter_genero']) && $params['filter_genero'] !== '' ? trim($params['filter_genero']) : '';
        $filterDepartamento = isset($params['filter_departamento']) && $params['filter_departamento'] !== '' ? (int)$params['filter_departamento'] : null;
        $filterPuesto = isset($params['filter_puesto']) && $params['filter_puesto'] !== '' ? (int)$params['filter_puesto'] : null;
        $filterEdadMin = isset($params['filter_edad_min']) && $params['filter_edad_min'] !== '' ? (int)$params['filter_edad_min'] : null;
        $filterEdadMax = isset($params['filter_edad_max']) && $params['filter_edad_max'] !== '' ? (int)$params['filter_edad_max'] : null;
        $filterFechaNacimientoDesde = isset($params['filter_fecha_nacimiento_desde']) && $params['filter_fecha_nacimiento_desde'] !== '' ? trim($params['filter_fecha_nacimiento_desde']) : '';
        $filterFechaNacimientoHasta = isset($params['filter_fecha_nacimiento_hasta']) && $params['filter_fecha_nacimiento_hasta'] !== '' ? trim($params['filter_fecha_nacimiento_hasta']) : '';

        // Column mapping
        $columns = ['e.id', 'e.foto', 'e.codigo', 'e.nombres', 'e.apellidos', 'e.edad', 'e.fecha_nacimiento', 
                    'e.genero', 'p.nombre', 'd.nombre', 'e.email', 'e.telefono', 'e.direccion', 'e.ciudad', 'e.comentarios'];
        
        $orderColumn = isset($columns[$orderColumnIndex]) ? $columns[$orderColumnIndex] : 'e.id';

        // Base query
        $baseQuery = "FROM empleados e 
                      LEFT JOIN puestos p ON e.puesto_id = p.id 
                      LEFT JOIN departamentos d ON e.departamento_id = d.id";

        // Build WHERE clause
        $conditions = [];
        $params_bind = [];

        // Global search
        if ($searchValue !== '') {
            $conditions[] = "(e.codigo LIKE :search OR e.nombres LIKE :search OR e.apellidos LIKE :search 
                            OR e.email LIKE :search OR e.telefono LIKE :search OR e.ciudad LIKE :search 
                            OR p.nombre LIKE :search OR d.nombre LIKE :search)";
            $params_bind[':search'] = '%' . $searchValue . '%';
        }

        // Apply filters
        if ($filterId !== null) {
            $conditions[] = "e.id = :filter_id";
            $params_bind[':filter_id'] = $filterId;
        }

        if ($filterNombres !== '') {
            $conditions[] = "e.nombres LIKE :filter_nombres";
            $params_bind[':filter_nombres'] = '%' . $filterNombres . '%';
        }

        if ($filterApellidos !== '') {
            $conditions[] = "e.apellidos LIKE :filter_apellidos";
            $params_bind[':filter_apellidos'] = '%' . $filterApellidos . '%';
        }

        if ($filterGenero !== '') {
            $conditions[] = "e.genero = :filter_genero";
            $params_bind[':filter_genero'] = $filterGenero;
        }

        if ($filterDepartamento !== null) {
            $conditions[] = "e.departamento_id = :filter_departamento";
            $params_bind[':filter_departamento'] = $filterDepartamento;
        }

        if ($filterPuesto !== null) {
            $conditions[] = "e.puesto_id = :filter_puesto";
            $params_bind[':filter_puesto'] = $filterPuesto;
        }

        // Age filter logic
        if ($filterEdadMin !== null && $filterEdadMax === null) {
            $conditions[] = "e.edad = :filter_edad_exact";
            $params_bind[':filter_edad_exact'] = $filterEdadMin;
        } elseif ($filterEdadMin !== null && $filterEdadMax !== null) {
            $conditions[] = "e.edad >= :filter_edad_min";
            $conditions[] = "e.edad <= :filter_edad_max";
            $params_bind[':filter_edad_min'] = $filterEdadMin;
            $params_bind[':filter_edad_max'] = $filterEdadMax;
        }

        // Birth date filter logic
        if ($filterFechaNacimientoDesde !== '' && $filterFechaNacimientoHasta === '') {
            $conditions[] = "e.fecha_nacimiento = :filter_fecha_nacimiento_exact";
            $params_bind[':filter_fecha_nacimiento_exact'] = $filterFechaNacimientoDesde;
        } elseif ($filterFechaNacimientoDesde !== '' && $filterFechaNacimientoHasta !== '') {
            $conditions[] = "e.fecha_nacimiento >= :filter_fecha_nacimiento_desde";
            $conditions[] = "e.fecha_nacimiento <= :filter_fecha_nacimiento_hasta";
            $params_bind[':filter_fecha_nacimiento_desde'] = $filterFechaNacimientoDesde;
            $params_bind[':filter_fecha_nacimiento_hasta'] = $filterFechaNacimientoHasta;
        }

        $whereClause = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';

        // Count total records
        $stmtTotal = $this->db->query("SELECT COUNT(*) as total FROM empleados");
        $totalRecords = $stmtTotal->fetch(\PDO::FETCH_ASSOC)['total'];

        // Count filtered records
        $stmtFiltered = $this->db->prepare("SELECT COUNT(*) as total $baseQuery $whereClause");
        foreach ($params_bind as $key => $value) {
            $stmtFiltered->bindValue($key, $value);
        }
        $stmtFiltered->execute();
        $totalFiltered = $stmtFiltered->fetch(\PDO::FETCH_ASSOC)['total'];

        // Get paginated data
        $sql = "SELECT e.*, p.nombre as puesto_nombre, d.nombre as departamento_nombre 
                $baseQuery 
                $whereClause 
                ORDER BY $orderColumn $orderDir 
                LIMIT :start, :length";
        
        $stmt = $this->db->prepare($sql);
        foreach ($params_bind as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':start', $start, \PDO::PARAM_INT);
        $stmt->bindValue(':length', $length, \PDO::PARAM_INT);
        $stmt->execute();
        
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Add thumbnail paths
        foreach ($rows as &$r) {
            $r['thumbnail'] = $this->getThumbnailPath($r['foto'] ?? null);
        }

        return [
            'draw' => isset($params['draw']) ? (int)$params['draw'] : 1,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $totalFiltered,
            'data' => $rows
        ];
    }

    /**
     * Get employee by ID
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare("
            SELECT e.*, 
                   p.nombre as puesto_nombre, 
                   d.nombre as departamento_nombre 
            FROM empleados e 
            LEFT JOIN puestos p ON e.puesto_id = p.id 
            LEFT JOIN departamentos d ON e.departamento_id = d.id 
            WHERE e.id = :id 
            LIMIT 1
        ");
        
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        if ($row) {
            $row['thumbnail'] = $this->getThumbnailPath($row['foto'] ?? null);
        }
        
        return $row;
    }

    /**
     * Create new employee
     */
    public function create($data, $files = [])
    {
        $foto = null;
        
        // Handle photo upload
        if (!empty($files['foto']['name'])) {
            $validated = $this->validateUploadedImage($files['foto']);
            if ($validated === false) {
                throw new Exception('El archivo no es una imagen válida');
            }

            $foto = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($files['foto']['name']));
            $dest = $this->uploadPath . $foto;
            
            if (!move_uploaded_file($files['foto']['tmp_name'], $dest)) {
                throw new Exception('No se pudo guardar la imagen');
            }
            
            $this->createThumbnail($dest, $this->thumbPath . $foto, 120, 120);
        }

        $stmt = $this->db->prepare("
            INSERT INTO empleados (
                codigo, nombres, apellidos, fecha_nacimiento, edad, foto, 
                puesto_id, departamento_id, genero, email, telefono, 
                direccion, ciudad, comentarios
            ) VALUES (
                :codigo, :nombres, :apellidos, :fecha_nacimiento, :edad, :foto, 
                :puesto_id, :departamento_id, :genero, :email, :telefono, 
                :direccion, :ciudad, :comentarios
            )
        ");

        $result = $stmt->execute([
            ':codigo' => uniqid('EMP'),
            ':nombres' => $data['nombres'],
            ':apellidos' => $data['apellidos'],
            ':fecha_nacimiento' => $data['fecha_nacimiento'],
            ':edad' => $this->calcularEdad($data['fecha_nacimiento']),
            ':foto' => $foto,
            ':puesto_id' => (isset($data['puesto_id']) && $data['puesto_id'] !== '') ? $data['puesto_id'] : null,
            ':departamento_id' => (isset($data['departamento_id']) && $data['departamento_id'] !== '') ? $data['departamento_id'] : null,
            ':genero' => $data['genero'],
            ':email' => $data['email'] ?? null,
            ':telefono' => $data['telefono'] ?? null,
            ':direccion' => $data['direccion'] ?? null,
            ':ciudad' => $data['ciudad'] ?? null,
            ':comentarios' => $data['comentarios'] ?? null
        ]);

        return $result ? $this->db->lastInsertId() : false;
    }

    /**
     * Update employee
     */
    public function update($data, $files = [])
    {
        $foto = $data['foto_actual'] ?? null;
        
        // Handle photo upload
        if (!empty($files['foto']['name'])) {
            $validated = $this->validateUploadedImage($files['foto']);
            if ($validated === false) {
                throw new Exception('El archivo no es una imagen válida');
            }

            // Delete old files
            if (!empty($foto)) {
                $this->deletePhoto($foto);
            }

            $foto = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($files['foto']['name']));
            $dest = $this->uploadPath . $foto;
            
            if (!move_uploaded_file($files['foto']['tmp_name'], $dest)) {
                throw new Exception('No se pudo guardar la imagen');
            }
            
            $this->createThumbnail($dest, $this->thumbPath . $foto, 120, 120);
        }

        $stmt = $this->db->prepare("
            UPDATE empleados SET 
                nombres = :nombres, 
                apellidos = :apellidos, 
                fecha_nacimiento = :fecha_nacimiento, 
                edad = :edad, 
                foto = :foto, 
                puesto_id = :puesto_id, 
                departamento_id = :departamento_id, 
                genero = :genero, 
                email = :email, 
                telefono = :telefono, 
                direccion = :direccion, 
                ciudad = :ciudad, 
                comentarios = :comentarios 
            WHERE id = :id
        ");

        return $stmt->execute([
            ':id' => $data['id'],
            ':nombres' => $data['nombres'] ?? null,
            ':apellidos' => $data['apellidos'] ?? null,
            ':fecha_nacimiento' => $data['fecha_nacimiento'] ?? null,
            ':edad' => isset($data['fecha_nacimiento']) ? $this->calcularEdad($data['fecha_nacimiento']) : null,
            ':foto' => $foto,
            ':puesto_id' => (isset($data['puesto_id']) && $data['puesto_id'] !== '') ? $data['puesto_id'] : null,
            ':departamento_id' => (isset($data['departamento_id']) && $data['departamento_id'] !== '') ? $data['departamento_id'] : null,
            ':genero' => $data['genero'] ?? null,
            ':email' => $data['email'] ?? null,
            ':telefono' => $data['telefono'] ?? null,
            ':direccion' => $data['direccion'] ?? null,
            ':ciudad' => $data['ciudad'] ?? null,
            ':comentarios' => $data['comentarios'] ?? null
        ]);
    }

    /**
     * Delete employee
     */
    public function delete($id)
    {
        // Get current photo to delete files
        $stmtSel = $this->db->prepare("SELECT foto FROM empleados WHERE id = :id LIMIT 1");
        $stmtSel->execute([':id' => $id]);
        $row = $stmtSel->fetch(\PDO::FETCH_ASSOC);
        
        if ($row && !empty($row['foto'])) {
            $this->deletePhoto($row['foto']);
        }

        $stmt = $this->db->prepare("DELETE FROM empleados WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Get list of puestos (positions)
     */
    public function getPuestos()
    {
        try {
            $stmt = $this->db->query("SELECT id, nombre FROM puestos ORDER BY nombre");
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get list of departamentos (departments)
     */
    public function getDepartamentos()
    {
        try {
            $stmt = $this->db->query("SELECT id, nombre FROM departamentos ORDER BY nombre");
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Count all employees
     */
    public function countAll()
    {
        $stmt = $this->db->query("SELECT COUNT(*) as c FROM empleados");
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return isset($row['c']) ? (int)$row['c'] : 0;
    }

    /**
     * Get database name (for debugging)
     */
    public function getDatabaseName()
    {
        $stmt = $this->db->query("SELECT DATABASE() as db");
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row['db'] ?? null;
    }

    // ==================== PRIVATE HELPER METHODS ====================

    /**
     * Calculate age from birth date
     */
    private function calcularEdad($fecha)
    {
        $nacimiento = new \DateTime($fecha);
        $hoy = new \DateTime();
        return $hoy->diff($nacimiento)->y;
    }

    /**
     * Get thumbnail path for a photo
     */
    private function getThumbnailPath($foto)
    {
        if (empty($foto)) {
            return null;
        }

        if (file_exists($this->thumbPath . $foto)) {
            return 'uploads/thumbs/' . $foto;
        } elseif (file_exists($this->uploadPath . $foto)) {
            return 'uploads/' . $foto;
        }

        return null;
    }

    /**
     * Delete photo and thumbnail files
     */
    private function deletePhoto($foto)
    {
        $file = $this->uploadPath . $foto;
        $thumb = $this->thumbPath . $foto;
        
        if (file_exists($file)) {
            @unlink($file);
        }
        if (file_exists($thumb)) {
            @unlink($thumb);
        }
    }

    /**
     * Validate uploaded image file
     */
    private function validateUploadedImage(array $file)
    {
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            if (empty($file['tmp_name']) || !file_exists($file['tmp_name'])) {
                return false;
            }
        }

        // Check file size (2MB max)
        $maxBytes = 2 * 1024 * 1024;
        if (!empty($file['size']) && $file['size'] > $maxBytes) {
            return false;
        }

        // Use finfo to get MIME type
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        } else {
            $mime = null;
        }

        $imageInfo = @getimagesize($file['tmp_name']);
        $mimeFromGetImage = $imageInfo['mime'] ?? null;

        $detectedMime = $mime ?: $mimeFromGetImage;
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        
        if (empty($detectedMime) || !array_key_exists($detectedMime, $allowed)) {
            return false;
        }

        // Verify image can be loaded
        $type = $imageInfo[2] ?? null;
        $ok = false;
        
        switch ($type) {
            case IMAGETYPE_JPEG:
                $res = @imagecreatefromjpeg($file['tmp_name']);
                $ok = $res !== false;
                break;
            case IMAGETYPE_PNG:
                $res = @imagecreatefrompng($file['tmp_name']);
                $ok = $res !== false;
                break;
            case IMAGETYPE_GIF:
                $res = @imagecreatefromgif($file['tmp_name']);
                $ok = $res !== false;
                break;
            default:
                $ok = false;
        }
        
        if (isset($res) && $res !== false) {
            imagedestroy($res);
        }
        
        if (!$ok) {
            return false;
        }

        return ['mime' => $detectedMime, 'ext' => $allowed[$detectedMime]];
    }

    /**
     * Create thumbnail from image
     */
    private function createThumbnail($srcPath, $destPath, $maxWidth = 120, $maxHeight = 120)
    {
        if (!extension_loaded('gd')) {
            return false;
        }

        list($width, $height, $type) = @getimagesize($srcPath);
        if (!$width || !$height) {
            return false;
        }

        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newW = (int)($width * $ratio);
        $newH = (int)($height * $ratio);

        $thumb = imagecreatetruecolor($newW, $newH);
        
        switch ($type) {
            case IMAGETYPE_JPEG:
                $src = imagecreatefromjpeg($srcPath);
                break;
            case IMAGETYPE_PNG:
                $src = imagecreatefrompng($srcPath);
                // Preserve transparency
                imagecolortransparent($thumb, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
                imagealphablending($thumb, false);
                imagesavealpha($thumb, true);
                break;
            case IMAGETYPE_GIF:
                $src = imagecreatefromgif($srcPath);
                break;
            default:
                return false;
        }

        imagecopyresampled($thumb, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        // Ensure destination directory exists
        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($thumb, $destPath, 85);
                break;
            case IMAGETYPE_PNG:
                imagepng($thumb, $destPath);
                break;
            case IMAGETYPE_GIF:
                imagegif($thumb, $destPath);
                break;
        }
        
        imagedestroy($thumb);
        imagedestroy($src);
        
        return true;
    }
}
