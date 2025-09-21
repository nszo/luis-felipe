<?php
/**
 * RESPONSE HANDLER - Manejo centralizado de respuestas HTTP
 *
 * Proporciona métodos estáticos para generar respuestas consistentes
 */

class Response {
    
    /**
     * Respuesta exitosa
     */
    public static function success($data = null, $message = 'Operación exitosa', $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('c')
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Respuesta de error
     */
    public static function error($message = 'Error interno del servidor', $statusCode = 500, $errors = null) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        
        $response = [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => date('c')
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Respuesta de validación
     */
    public static function validationError($errors, $message = 'Error de validación') {
        self::error($message, 422, $errors);
    }
    
    /**
     * Respuesta no autorizada
     */
    public static function unauthorized($message = 'No autorizado') {
        self::error($message, 401);
    }
    
    /**
     * Respuesta prohibida
     */
    public static function forbidden($message = 'Acceso prohibido') {
        self::error($message, 403);
    }
    
    /**
     * Respuesta no encontrada
     */
    public static function notFound($message = 'Recurso no encontrado') {
        self::error($message, 404);
    }
    
    /**
     * Respuesta de método no permitido
     */
    public static function methodNotAllowed($message = 'Método no permitido') {
        self::error($message, 405);
    }
    
    /**
     * Respuesta de conflicto
     */
    public static function conflict($message = 'Conflicto de recursos') {
        self::error($message, 409);
    }
    
    /**
     * Respuesta de demasiadas peticiones
     */
    public static function tooManyRequests($message = 'Demasiadas peticiones') {
        self::error($message, 429);
    }
    
    /**
     * Respuesta de servidor no disponible
     */
    public static function serviceUnavailable($message = 'Servicio no disponible') {
        self::error($message, 503);
    }
    
    /**
     * Respuesta con paginación
     */
    public static function paginated($data, $pagination, $message = 'Datos obtenidos exitosamente') {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'pagination' => $pagination,
            'timestamp' => date('c')
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Respuesta de archivo
     */
    public static function file($filePath, $filename = null, $contentType = 'application/octet-stream') {
        if (!file_exists($filePath)) {
            self::notFound('Archivo no encontrado');
        }
        
        if (!$filename) {
            $filename = basename($filePath);
        }
        
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
        
        readfile($filePath);
        exit;
    }
    
    /**
     * Respuesta de imagen
     */
    public static function image($imagePath, $contentType = 'image/jpeg') {
        if (!file_exists($imagePath)) {
            self::notFound('Imagen no encontrada');
        }
        
        header('Content-Type: ' . $contentType);
        header('Content-Length: ' . filesize($imagePath));
        header('Cache-Control: public, max-age=31536000');
        
        readfile($imagePath);
        exit;
    }
    
    /**
     * Respuesta de redirección
     */
    public static function redirect($url, $statusCode = 302) {
        http_response_code($statusCode);
        header('Location: ' . $url);
        exit;
    }
    
    /**
     * Respuesta de opciones CORS
     */
    public static function cors($allowedMethods = ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods));
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
}
