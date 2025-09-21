<?php
/**
 * Endpoint: POST /users/change-password
 * Cambia la contraseña del usuario autenticado
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Logger.php';
require_once __DIR__ . '/../../../middlewares/Auth.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Método no permitido', 405);
}

// Obtener usuario autenticado
$user = Auth::require();

// Obtener datos de entrada
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    Response::validationError(['input' => ['Datos JSON requeridos']]);
}

// Validar datos de entrada
require_once __DIR__ . '/../../../security/Validator.php';

$validated = Validator::quick($input, [
    'currentPassword' => 'required|min:1',
    'newPassword' => 'required|min:6'
]);

try {
    // Obtener conexión segura a la base de datos
    $db = getSecureDB();

    // Obtener contraseña actual del usuario
    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = $db->query($sql, [$user['id']]);
    $userData = $stmt->fetch();

    if (!$userData) {
        Response::error('Usuario no encontrado', 404);
    }

    // Verificar contraseña actual
    if (!password_verify($validated['currentPassword'], $userData['password'])) {
        Response::validationError(['currentPassword' => ['Contraseña actual incorrecta']]);
    }

    // Hash de la nueva contraseña
    $newHashedPassword = password_hash($validated['newPassword'], PASSWORD_DEFAULT);

    // Actualizar contraseña
    $updateSql = "UPDATE users SET password = ?, updatedAt = NOW() WHERE id = ?";
    $db->query($updateSql, [$newHashedPassword, $user['id']]);

    // Log de cambio de contraseña
    Logger::api('Password changed', [
        'user_id' => $user['id'],
        'username' => $user['username']
    ]);

    Response::success(null, 'Contraseña actualizada exitosamente');

} catch (Exception $e) {
    Logger::error('Password change error', ['error' => $e->getMessage()]);
    Response::error('Error al cambiar la contraseña', 500);
}
?>
