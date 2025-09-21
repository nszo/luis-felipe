<?php
/**
 * Endpoint: POST /auth/register
 * Maneja el registro de nuevos usuarios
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

$validated = Validator::validateRegister($input);

try {
    // Obtener conexión segura a la base de datos
    $db = getSecureDB();

    // Verificar si el username ya existe
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $db->query($sql, [$validated['username']]);
    if ($stmt->fetch()) {
        Response::validationError(['username' => ['El nombre de usuario ya está registrado']]);
    }

    // Verificar si el email ya existe
    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $db->query($sql, [$validated['email']]);
    if ($stmt->fetch()) {
        Response::validationError(['email' => ['El email ya está registrado']]);
    }

    // Hash de la contraseña
    $hashedPassword = password_hash($validated['password'], PASSWORD_DEFAULT);

    // Configuraciones por defecto
    $defaultSettings = json_encode([
        'notifications' => true,
        'currency' => 'USD',
        'theme' => 'light'
    ]);

    // Estadísticas por defecto
    $defaultStats = json_encode([
        'totalSavings' => 0,
        'totalIncome' => 0,
        'totalExpenses' => 0,
        'streak' => 0
    ]);

    // Insertar nuevo usuario
    $sql = "INSERT INTO users (username, email, password, firstName, lastName, role, status, settings, stats, createdAt, updatedAt) 
            VALUES (?, ?, ?, ?, ?, 'user', 'active', ?, ?, NOW(), NOW())";

    $stmt = $db->query($sql, [
        $validated['username'],
        $validated['email'],
        $hashedPassword,
        $validated['firstName'],
        $validated['lastName'],
        $defaultSettings,
        $defaultStats
    ]);

    $userId = $db->lastInsertId();

    // Log de registro exitoso
    Logger::auth('User registered', [
        'user_id' => $userId,
        'username' => $validated['username'],
        'email' => $validated['email']
    ]);

    // Obtener el usuario creado
    $sql = "SELECT id, username, email, firstName, lastName, role, status, settings, stats, createdAt, updatedAt
            FROM users WHERE id = ?";
    $stmt = $db->query($sql, [$userId]);
    $user = $stmt->fetch();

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
    ], 'Usuario registrado exitosamente');

} catch (Exception $e) {
    Logger::error('Registration error', ['error' => $e->getMessage()]);
    Response::error('Error en el proceso de registro', 500);
}
?>
