<?php
/**
 * Employee Service
 * Contains all business logic for employee management
 */

namespace App\Services;

use App\Models\EmpleadoModel;
use DateTime;

class EmpleadoService
{
    private $empleadoModel;
    
    // Business rules constants
    const MIN_AGE_FULL_TIME = 18;
    const MIN_AGE_PART_TIME = 16;
    const MIN_AGE_ABSOLUTE = 14; // With parental consent
    const MAX_MINOR_HOURS_PER_WEEK = 20;
    
    public function __construct()
    {
        $this->empleadoModel = new EmpleadoModel();
    }
    
    /**
     * Validate if employee can be hired based on age and employment type
     * @param string $fechaNacimiento Date of birth (YYYY-MM-DD)
     * @param string $tipoContrato 'full-time', 'part-time', 'internship'
     * @param bool $parentalConsent Whether parental consent is provided
     * @return array Validation result with status and messages
     */
    public function validateEmployeeAge($fechaNacimiento, $tipoContrato = 'full-time', $parentalConsent = false)
    {
        $age = $this->calculateAge($fechaNacimiento);
        $isMinor = $this->isMinor($fechaNacimiento);
        
        $result = [
            'valid' => false,
            'age' => $age,
            'is_minor' => $isMinor,
            'messages' => [],
            'warnings' => [],
            'restrictions' => []
        ];
        
        // Absolute minimum age check
        if ($age < self::MIN_AGE_ABSOLUTE) {
            $result['messages'][] = "Employee must be at least " . self::MIN_AGE_ABSOLUTE . " years old to work.";
            $result['messages'][] = "Current age: {$age} years old.";
            return $result;
        }
        
        // Age 14-15: Only with parental consent and restrictions
        if ($age >= self::MIN_AGE_ABSOLUTE && $age < self::MIN_AGE_PART_TIME) {
            if (!$parentalConsent) {
                $result['messages'][] = "Employees under " . self::MIN_AGE_PART_TIME . " require parental consent.";
                $result['messages'][] = "Please provide parental consent documentation.";
                return $result;
            }
            
            if ($tipoContrato === 'full-time') {
                $result['messages'][] = "Full-time employment not allowed for employees under " . self::MIN_AGE_PART_TIME . ".";
                $result['messages'][] = "Only part-time or internship positions are available.";
                return $result;
            }
            
            $result['valid'] = true;
            $result['warnings'][] = "Employee is a minor (age {$age}).";
            $result['warnings'][] = "Parental consent is required.";
            $result['restrictions'][] = "Maximum " . self::MAX_MINOR_HOURS_PER_WEEK . " hours per week.";
            $result['restrictions'][] = "Cannot work between 10 PM and 6 AM.";
            $result['restrictions'][] = "Cannot work during school hours.";
            $result['restrictions'][] = "Cannot operate heavy machinery.";
            return $result;
        }
        
        // Age 16-17: Part-time or full-time with restrictions
        if ($age >= self::MIN_AGE_PART_TIME && $age < self::MIN_AGE_FULL_TIME) {
            $result['valid'] = true;
            $result['warnings'][] = "Employee is a minor (age {$age}).";
            
            if ($tipoContrato === 'full-time') {
                $result['warnings'][] = "Full-time employment for minors requires additional documentation.";
                $result['restrictions'][] = "Maximum 8 hours per day, 40 hours per week.";
                $result['restrictions'][] = "Cannot work between 11 PM and 6 AM on school nights.";
            } else {
                $result['restrictions'][] = "Maximum " . self::MAX_MINOR_HOURS_PER_WEEK . " hours per week during school year.";
            }
            
            $result['restrictions'][] = "Cannot work in hazardous conditions.";
            $result['restrictions'][] = "Must maintain school attendance.";
            return $result;
        }
        
        // Age 18+: No restrictions
        if ($age >= self::MIN_AGE_FULL_TIME) {
            $result['valid'] = true;
            $result['messages'][] = "Employee meets all age requirements.";
            return $result;
        }
        
        return $result;
    }
    
    /**
     * Check if employee is a minor (under 18)
     * @param string $fechaNacimiento Date of birth (YYYY-MM-DD)
     * @return bool
     */
    public function isMinor($fechaNacimiento)
    {
        $age = $this->calculateAge($fechaNacimiento);
        return $age < self::MIN_AGE_FULL_TIME;
    }
    
    /**
     * Calculate employee age
     * @param string $fechaNacimiento Date of birth (YYYY-MM-DD)
     * @return int Age in years
     */
    public function calculateAge($fechaNacimiento)
    {
        if (empty($fechaNacimiento)) {
            return 0;
        }
        
        $birthDate = new DateTime($fechaNacimiento);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
        
        return $age;
    }
    
    /**
     * Calculate years of service
     * @param string $fechaIngreso Date of hire (YYYY-MM-DD)
     * @return int Years of service
     */
    public function calculateYearsOfService($fechaIngreso)
    {
        if (empty($fechaIngreso)) {
            return 0;
        }
        
        $hireDate = new DateTime($fechaIngreso);
        $today = new DateTime();
        $years = $today->diff($hireDate)->y;
        
        return $years;
    }
    
    /**
     * Validate employee data before creation/update
     * @param array $data Employee data
     * @param bool $isUpdate Whether this is an update operation
     * @return array Validation result
     */
    public function validateEmployeeData($data, $isUpdate = false)
    {
        $errors = [];
        $warnings = [];
        
        // Required fields
        if (!$isUpdate || isset($data['nombre'])) {
            if (empty($data['nombre'])) {
                $errors[] = "Employee name is required.";
            } elseif (strlen($data['nombre']) < 2) {
                $errors[] = "Employee name must be at least 2 characters.";
            }
        }
        
        if (!$isUpdate || isset($data['apellido'])) {
            if (empty($data['apellido'])) {
                $errors[] = "Employee last name is required.";
            } elseif (strlen($data['apellido']) < 2) {
                $errors[] = "Employee last name must be at least 2 characters.";
            }
        }
        
        // Email validation
        if (!$isUpdate || isset($data['email'])) {
            if (!empty($data['email'])) {
                if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Invalid email format.";
                }
                
                // Check if email already exists (if not updating same employee)
                if (!$isUpdate || (isset($data['id']) && $this->isEmailTaken($data['email'], $data['id']))) {
                    $errors[] = "Email already exists.";
                }
            }
        }
        
        // Phone validation
        if (!empty($data['telefono'])) {
            $phone = preg_replace('/[^0-9]/', '', $data['telefono']);
            if (strlen($phone) < 10) {
                $errors[] = "Phone number must be at least 10 digits.";
            }
        }
        
        // Date of birth validation
        if (!$isUpdate || isset($data['fecha_nacimiento'])) {
            if (!empty($data['fecha_nacimiento'])) {
                if (!$this->isValidDate($data['fecha_nacimiento'])) {
                    $errors[] = "Invalid date of birth format. Use YYYY-MM-DD.";
                } else {
                    // Validate age
                    $tipoContrato = $data['tipo_contrato'] ?? 'full-time';
                    $parentalConsent = $data['parental_consent'] ?? false;
                    
                    $ageValidation = $this->validateEmployeeAge(
                        $data['fecha_nacimiento'],
                        $tipoContrato,
                        $parentalConsent
                    );
                    
                    if (!$ageValidation['valid']) {
                        foreach ($ageValidation['messages'] as $message) {
                            $errors[] = $message;
                        }
                    } else {
                        foreach ($ageValidation['warnings'] as $warning) {
                            $warnings[] = $warning;
                        }
                    }
                }
            }
        }
        
        // Date of hire validation
        if (!$isUpdate || isset($data['fecha_ingreso'])) {
            if (!empty($data['fecha_ingreso'])) {
                if (!$this->isValidDate($data['fecha_ingreso'])) {
                    $errors[] = "Invalid hire date format. Use YYYY-MM-DD.";
                } else {
                    // Hire date cannot be in the future
                    $hireDate = new DateTime($data['fecha_ingreso']);
                    $today = new DateTime();
                    
                    if ($hireDate > $today) {
                        $errors[] = "Hire date cannot be in the future.";
                    }
                    
                    // If both dates provided, hire date must be after birth date
                    if (!empty($data['fecha_nacimiento'])) {
                        $birthDate = new DateTime($data['fecha_nacimiento']);
                        $minHireAge = clone $birthDate;
                        $minHireAge->modify('+' . self::MIN_AGE_ABSOLUTE . ' years');
                        
                        if ($hireDate < $minHireAge) {
                            $errors[] = "Hire date must be at least " . self::MIN_AGE_ABSOLUTE . " years after birth date.";
                        }
                    }
                }
            }
        }
        
        // Salary validation
        if (!empty($data['salario'])) {
            if (!is_numeric($data['salario']) || $data['salario'] < 0) {
                $errors[] = "Salary must be a positive number.";
            } elseif ($data['salario'] < 100) {
                $warnings[] = "Salary seems unusually low. Please verify.";
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }
    
    /**
     * Check if email is already taken by another employee
     * @param string $email
     * @param int|null $excludeId Employee ID to exclude from check
     * @return bool
     */
    private function isEmailTaken($email, $excludeId = null)
    {
        // This would query the database to check
        // For now, return false
        return false;
    }
    
    /**
     * Validate date format
     * @param string $date Date string
     * @return bool
     */
    private function isValidDate($date)
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
    
    /**
     * Get employee work restrictions based on age
     * @param string $fechaNacimiento Date of birth
     * @return array List of restrictions
     */
    public function getWorkRestrictions($fechaNacimiento)
    {
        $age = $this->calculateAge($fechaNacimiento);
        
        if ($age >= self::MIN_AGE_FULL_TIME) {
            return [];
        }
        
        $restrictions = [];
        
        if ($age < self::MIN_AGE_PART_TIME) {
            $restrictions[] = "Maximum " . self::MAX_MINOR_HOURS_PER_WEEK . " hours per week";
            $restrictions[] = "Cannot work between 10 PM and 6 AM";
            $restrictions[] = "Cannot work during school hours";
            $restrictions[] = "Cannot operate heavy machinery";
            $restrictions[] = "Requires parental consent";
        } elseif ($age < self::MIN_AGE_FULL_TIME) {
            $restrictions[] = "Maximum 40 hours per week";
            $restrictions[] = "Cannot work between 11 PM and 6 AM on school nights";
            $restrictions[] = "Cannot work in hazardous conditions";
            $restrictions[] = "Must maintain school attendance";
        }
        
        return $restrictions;
    }
    
    /**
     * Prepare employee data with calculated fields
     * @param array $empleado Employee data
     * @return array Enhanced employee data
     */
    public function enrichEmployeeData($empleado)
    {
        if (!empty($empleado['fecha_nacimiento'])) {
            $empleado['edad'] = $this->calculateAge($empleado['fecha_nacimiento']);
            $empleado['es_menor'] = $this->isMinor($empleado['fecha_nacimiento']);
            $empleado['restricciones'] = $this->getWorkRestrictions($empleado['fecha_nacimiento']);
        }
        
        if (!empty($empleado['fecha_ingreso'])) {
            $empleado['anos_servicio'] = $this->calculateYearsOfService($empleado['fecha_ingreso']);
        }
        
        return $empleado;
    }
}
