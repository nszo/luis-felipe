<?php
/**
 * Endpoint: GET /admin/users
 * Obtiene todos los usuarios (solo para administradores)
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../middlewares/Auth.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Método no permitido', 405);
}

// Obtener usuario autenticado (debe ser admin)
$user = Auth::requireAdmin();

try {
    // Obtener conexión segura a la base de datos
    $db = getSecureDB();

    // Obtener parámetros de consulta
    $limit = min((int)($_GET['limit'] ?? 50), 100); // Máximo 100
    $offset = (int)($_GET['offset'] ?? 0);

    // Construir consulta
    $sql = "SELECT id, username, email, firstName, lastName, role, status, settings, stats, createdAt, updatedAt
            FROM users 
            ORDER BY createdAt DESC 
            LIMIT ? OFFSET ?";

    $stmt = $db->query($sql, [$limit, $offset]);
    $users = $stmt->fetchAll();

    // Decodificar JSON fields y remover información sensible
    foreach ($users as &$user) {
        $user['settings'] = $user['settings'] ? json_decode($user['settings'], true) : [];
        $user['stats'] = $user['stats'] ? json_decode($user['stats'], true) : [];
        // No incluir password por seguridad
    }

    // Obtener total de usuarios para paginación
    $countSql = "SELECT COUNT(*) as total FROM users";
    $countStmt = $db->query($countSql);
    $total = $countStmt->fetch()['total'];

    Response::paginated($users, [
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset,
        'has_more' => ($offset + $limit) < $total
    ], 'Usuarios obtenidos exitosamente');

} catch (Exception $e) {
    Response::error('Error al obtener usuarios', 500);
}
?>
