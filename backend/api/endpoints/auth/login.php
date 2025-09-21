<?php
/**
 * Endpoint: POST /auth/login
 * Maneja el proceso de autenticación de usuarios
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Logger.php';
require_once __DIR__ . '/../../../middlewares/Auth.php';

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

$validated = Validator::validateLogin($input);
$username = $validated['username'];
$password = $validated['password'];

// Verificar protección contra fuerza bruta
Auth::checkBruteForce($username);

try {
    // Obtener conexión a la base de datos
    $db = Database::getInstance();

    // Buscar usuario
    $sql = "SELECT id, username, email, firstName, lastName, password, role, status, settings, stats, createdAt, updatedAt
            FROM users
            WHERE (username = ? OR email = ?) AND status = 'active'";

    $stmt = $db->query($sql, [$username, $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        Auth::recordFailedLogin($username);
        Logger::auth('Failed login attempt', ['username' => $username]);
        Response::unauthorized('Credenciales inválidas');
    }

    // Login exitoso
    Auth::clearLoginAttempts($username);

    // Generar tokens
    $token = Auth::generateJWT($user['id']);
    $refreshToken = Auth::generateSessionToken($user['id']);

    // Log de login exitoso
    Logger::auth('Successful login', [
        'user_id' => $user['id'],
        'username' => $user['username']
    ]);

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
        ],
        'token' => $token,
        'refresh_token' => $refreshToken,
        'expires_in' => JWT_EXPIRY
    ], 'Login exitoso');

} catch (Exception $e) {
    Logger::error('Login error', ['error' => $e->getMessage()]);
    Response::error('Error en el proceso de login', 500);
}
?>
