<?php
/**
 * API ENTRY POINT - Punto de entrada principal de la API
 *
 * Este archivo maneja todas las peticiones a la API
 */

// Cargar configuración
require_once __DIR__ . '/../config.php';

// Cargar CORS
require_once __DIR__ . '/../core/Cors.php';

// Configurar CORS según el entorno
if (isLocal()) {
    Cors::handleDev();
} else {
    Cors::handle();
}

// Cargar Logger
require_once __DIR__ . '/../core/Logger.php';
Logger::init();

// Cargar Router
require_once __DIR__ . '/router.php';

try {
    // Obtener la ruta y método de la petición
    $path = $_SERVER['REQUEST_URI'] ?? '/';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    
    // Remover el prefijo de la API si existe
    $path = str_replace('/api', '', $path);
    $path = str_replace('/backend/api', '', $path);
    
    // Log de la petición
    Logger::api('API Request', [
        'method' => $method,
        'path' => $path,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    // Crear y manejar el router
    $router = new ApiRouter();
    $router->handle($path, $method);
    
} catch (Exception $e) {
    Logger::error('API Error', [
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    
    require_once __DIR__ . '/../core/Response.php';
    Response::error('Error interno del servidor', 500);
}
?>
