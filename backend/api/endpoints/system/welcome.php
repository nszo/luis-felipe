<?php
/**
 * Endpoint: GET /
 * Página de bienvenida de la API
 */

require_once __DIR__ . '/../../../core/Response.php';

Response::success([
    'message' => '¡Bienvenido a la API de Ahorra Oink!',
    'version' => APP_VERSION,
    'environment' => ENVIRONMENT,
    'timestamp' => date('c'),
    'endpoints' => [
        'auth' => [
            'POST /auth/login' => 'Iniciar sesión',
            'POST /auth/register' => 'Registrar usuario',
            'GET /auth/me' => 'Obtener usuario actual',
            'POST /auth/logout' => 'Cerrar sesión'
        ],
        'transactions' => [
            'GET /transactions' => 'Obtener transacciones',
            'POST /transactions/create' => 'Crear transacción',
            'GET /transactions/stats' => 'Obtener estadísticas'
        ],
        'goals' => [
            'GET /goals' => 'Obtener metas',
            'POST /goals/create' => 'Crear meta'
        ],
        'admin' => [
            'GET /admin/users' => 'Obtener usuarios (admin)',
            'GET /admin/stats' => 'Obtener estadísticas (admin)'
        ]
    ]
], 'API funcionando correctamente');
?>
