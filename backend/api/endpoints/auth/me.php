<?php
/**
 * Endpoint: GET /auth/me
 * Obtiene información del usuario autenticado
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../middlewares/Auth.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Método no permitido', 405);
}

try {
    // Obtener usuario autenticado
    $user = Auth::require();

    // Decodificar JSON fields
    $settings = $user['settings'] ? json_decode($user['settings'], true) : [];
    $stats = $user['stats'] ? json_decode($user['stats'], true) : [];

    Response::success([
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'firstName' => $user['firstName'],
            'lastName' => $user['lastName'],
            'role' => $user['role'],
            'status' => $user['status'],
            'settings' => $settings,
            'stats' => $stats,
            'createdAt' => $user['createdAt'],
            'updatedAt' => $user['updatedAt']
        ]
    ], 'Usuario obtenido exitosamente');

} catch (Exception $e) {
    Response::error('Error al obtener usuario', 500);
}
?>
