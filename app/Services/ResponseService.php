<?php
/**
 * Response Service
 * Standardizes API responses
 */

namespace App\Services;

class ResponseService
{
    public static function success($data = null, $message = '', $code = 200)
    {
        http_response_code($code);
        header('Content-Type: application/json');
        
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data
        ];

        echo json_encode($response, JSON_PRETTY_PRINT);
        exit;
    }

    public static function error($message, $code = 400, $errors = null)
    {
        http_response_code($code);
        header('Content-Type: application/json');
        
        $response = [
            'success' => false,
            'error' => self::getErrorType($code),
            'message' => $message
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        echo json_encode($response, JSON_PRETTY_PRINT);
        exit;
    }

    public static function notFound($message = 'Resource not found')
    {
        self::error($message, 404);
    }

    public static function created($data, $message = 'Resource created successfully')
    {
        self::success($data, $message, 201);
    }

    public static function noContent()
    {
        http_response_code(204);
        exit;
    }

    private static function getErrorType($code)
    {
        $types = [
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            422 => 'Validation Error',
            500 => 'Internal Server Error'
        ];

        return $types[$code] ?? 'Error';
    }
}
