<?php
/**
 * Endpoint: PUT /users/profile/update
 * Actualiza el perfil del usuario autenticado
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Logger.php';
require_once __DIR__ . '/../../../middlewares/Auth.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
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

$validated = Validator::validateUser($input);

try {
    // Obtener conexión segura a la base de datos
    $db = getSecureDB();

    // Verificar si el username ya existe (si se está cambiando)
    if (isset($validated['username']) && $validated['username'] !== $user['username']) {
        $sql = "SELECT id FROM users WHERE username = ? AND id != ?";
        $stmt = $db->query($sql, [$validated['username'], $user['id']]);
        if ($stmt->fetch()) {
            Response::validationError(['username' => ['El nombre de usuario ya está registrado']]);
        }
    }

    // Verificar si el email ya existe (si se está cambiando)
    if (isset($validated['email']) && $validated['email'] !== $user['email']) {
        $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $db->query($sql, [$validated['email'], $user['id']]);
        if ($stmt->fetch()) {
            Response::validationError(['email' => ['El email ya está registrado']]);
        }
    }

    // Preparar datos para actualización
    $updateFields = [];
    $updateValues = [];

    if (isset($validated['username'])) {
        $updateFields[] = 'username = ?';
        $updateValues[] = $validated['username'];
    }

    if (isset($validated['email'])) {
        $updateFields[] = 'email = ?';
        $updateValues[] = $validated['email'];
    }

    if (isset($validated['firstName'])) {
        $updateFields[] = 'firstName = ?';
        $updateValues[] = $validated['firstName'];
    }

    if (isset($validated['lastName'])) {
        $updateFields[] = 'lastName = ?';
        $updateValues[] = $validated['lastName'];
    }

    if (isset($validated['password'])) {
        $updateFields[] = 'password = ?';
        $updateValues[] = password_hash($validated['password'], PASSWORD_DEFAULT);
    }

    if (empty($updateFields)) {
        Response::validationError(['input' => ['No hay datos para actualizar']]);
    }

    $updateFields[] = 'updatedAt = NOW()';
    $updateValues[] = $user['id'];

    // Actualizar usuario
    $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $db->query($sql, $updateValues);

    // Obtener usuario actualizado
    $sql = "SELECT id, username, email, firstName, lastName, role, status, settings, stats, createdAt, updatedAt
            FROM users WHERE id = ?";
    $stmt = $db->query($sql, [$user['id']]);
    $updatedUser = $stmt->fetch();

    // Decodificar JSON fields
    $settings = $updatedUser['settings'] ? json_decode($updatedUser['settings'], true) : [];
    $stats = $updatedUser['stats'] ? json_decode($updatedUser['stats'], true) : [];

    // Log de actualización de perfil
    Logger::api('Profile updated', [
        'user_id' => $user['id'],
        'updated_fields' => array_keys($validated)
    ]);

    Response::success([
        'user' => [
            'id' => $updatedUser['id'],
            'username' => $updatedUser['username'],
            'email' => $updatedUser['email'],
            'firstName' => $updatedUser['firstName'],
            'lastName' => $updatedUser['lastName'],
            'role' => $updatedUser['role'],
            'status' => $updatedUser['status'],
            'settings' => $settings,
            'stats' => $stats,
            'createdAt' => $updatedUser['createdAt'],
            'updatedAt' => $updatedUser['updatedAt']
        ]
    ], 'Perfil actualizado exitosamente');

} catch (Exception $e) {
    Logger::error('Profile update error', ['error' => $e->getMessage()]);
    Response::error('Error al actualizar el perfil', 500);
}
?>
