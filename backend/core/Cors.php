<?php
/**
 * CORS HANDLER - Manejo de Cross-Origin Resource Sharing
 *
 * Configuración segura de CORS para la API
 */

class Cors {
    
    /**
     * Configuración de CORS
     */
    public static function handle() {
        // Obtener origen de la petición
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        // Lista de orígenes permitidos
        $allowedOrigins = [
            'http://localhost:5173',  // Vite dev server
            'http://localhost:3000',  // React dev server
            'http://127.0.0.1:5173',
            'http://127.0.0.1:3000',
            'ahorra.nszo.top'
            // Agregar más orígenes según sea necesario
        ];
        
        // En producción, agregar el dominio real
        if (defined('FRONTEND_URL') && FRONTEND_URL) {
            $allowedOrigins[] = FRONTEND_URL;
        }
        
        // Verificar si el origen está permitido
        if (in_array($origin, $allowedOrigins)) {
            header('Access-Control-Allow-Origin: ' . $origin);
        } else {
            // En desarrollo, permitir localhost
            if (isLocal() && (strpos($origin, 'localhost') !== false || strpos($origin, '127.0.0.1') !== false)) {
                header('Access-Control-Allow-Origin: ' . $origin);
            }
        }
        
        // Headers de CORS
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');
        
        // Manejar preflight requests
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
    
    /**
     * Configuración de CORS para desarrollo
     */
    public static function handleDev() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
    
    /**
     * Configuración de CORS para producción
     */
    public static function handleProduction() {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        // Solo permitir orígenes específicos en producción
        $allowedOrigins = [];
        if (defined('FRONTEND_URL') && FRONTEND_URL) {
            $allowedOrigins[] = FRONTEND_URL;
        }
        
        if (in_array($origin, $allowedOrigins)) {
            header('Access-Control-Allow-Origin: ' . $origin);
        }
        
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
}
