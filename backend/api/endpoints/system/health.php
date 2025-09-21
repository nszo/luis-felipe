<?php
/**
 * Endpoint: GET /system/health
 * Verificación de salud del sistema
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';

try {
    // Verificar conexión a la base de datos
    $db = getSecureDB();
    $stmt = $db->query("SELECT 1");
    
    $health = [
        'status' => 'healthy',
        'timestamp' => date('c'),
        'database' => 'connected',
        'environment' => ENVIRONMENT,
        'version' => APP_VERSION
    ];
    
    Response::success($health, 'Sistema funcionando correctamente');
    
} catch (Exception $e) {
    Response::error('Sistema no saludable', 503, [
        'database' => 'disconnected',
        'error' => $e->getMessage()
    ]);
}
?>
