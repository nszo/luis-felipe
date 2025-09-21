<?php
/**
 * Endpoint: POST /auth/forgot-password
 * Maneja la recuperación de contraseña
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Logger.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Método no permitido', 405);
}

// Obtener datos de entrada
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    Response::validationError(['input' => ['Datos JSON requeridos']]);
}

// Validar datos de entrada
require_once __DIR__ . '/../../../security/Validator.php';

$validated = Validator::quick($input, [
    'username' => 'required|min:3'
]);

$username = $validated['username'];

try {
    // Obtener conexión segura a la base de datos
    $db = getSecureDB();

    // Buscar usuario
    $sql = "SELECT id, username, email FROM users WHERE (username = ? OR email = ?) AND status = 'active'";
    $stmt = $db->query($sql, [$username, $username]);
    $user = $stmt->fetch();

    if (!$user) {
        // Por seguridad, no revelar si el usuario existe o no
        Response::success(null, 'Si el usuario existe, se ha enviado información de recuperación');
    }

    // Log de solicitud de recuperación
    Logger::auth('Password recovery requested', [
        'user_id' => $user['id'],
        'username' => $user['username']
    ]);

    // En una aplicación real, aquí se enviaría un email de recuperación
    // Por ahora solo simulamos que se envió
    Response::success(null, 'Si el usuario existe, se ha enviado información de recuperación');

} catch (Exception $e) {
    Logger::error('Forgot password error', ['error' => $e->getMessage()]);
    Response::error('Error en el proceso de recuperación', 500);
}
?>
