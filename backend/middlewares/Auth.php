<?php
/**
 * AUTH MIDDLEWARE - Middleware de autenticación
 *
 * Maneja la autenticación JWT y validación de usuarios
 */

require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Logger.php';

class Auth {
    
    /**
     * Requiere autenticación
     */
    public static function require() {
        $token = self::getBearerToken();
        
        if (!$token) {
            Logger::auth('Token no proporcionado');
            Response::unauthorized('Token de acceso requerido');
        }
        
        $user = self::validateToken($token);
        
        if (!$user) {
            Logger::auth('Token inválido', ['token' => substr($token, 0, 20) . '...']);
            Response::unauthorized('Token inválido o expirado');
        }
        
        return $user;
    }
    
    /**
     * Requiere permisos de administrador
     */
    public static function requireAdmin() {
        $user = self::require();
        
        if ($user['role'] !== 'admin') {
            Logger::auth('Acceso denegado - no es admin', ['user_id' => $user['id']]);
            Response::forbidden('Se requieren permisos de administrador');
        }
        
        return $user;
    }
    
    /**
     * Obtiene el token Bearer del header
     */
    private static function getBearerToken() {
        $headers = getallheaders();
        
        if (isset($headers['Authorization'])) {
            $auth = $headers['Authorization'];
        } elseif (isset($headers['authorization'])) {
            $auth = $headers['authorization'];
        } else {
            return null;
        }
        
        if (preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Valida un token JWT
     */
    public static function validateToken($token) {
        try {
            $parts = explode('.', $token);
            
            if (count($parts) !== 3) {
                return false;
            }
            
            $header = json_decode(base64_decode($parts[0]), true);
            $payload = json_decode(base64_decode($parts[1]), true);
            $signature = $parts[2];
            
            // Verificar firma
            $expectedSignature = base64_encode(hash_hmac('sha256', $parts[0] . '.' . $parts[1], JWT_SECRET, true));
            
            if (!hash_equals($expectedSignature, $signature)) {
                return false;
            }
            
            // Verificar expiración
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                return false;
            }
            
            // Obtener usuario de la base de datos
            $db = getSecureDB();
            $sql = "SELECT id, username, email, firstName, lastName, role, settings, stats, createdAt, updatedAt 
                    FROM users WHERE id = ? AND status = 'active'";
            
            $stmt = $db->query($sql, [$payload['user_id']]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return false;
            }
            
            // Decodificar JSON fields
            if ($user['settings']) {
                $user['settings'] = json_decode($user['settings'], true);
            }
            if ($user['stats']) {
                $user['stats'] = json_decode($user['stats'], true);
            }
            
            return $user;
            
        } catch (Exception $e) {
            Logger::error('Error validating token', ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * Genera un token JWT
     */
    public static function generateJWT($userId) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'user_id' => $userId,
            'iat' => time(),
            'exp' => time() + JWT_EXPIRY
        ]);
        
        $headerEncoded = base64_encode($header);
        $payloadEncoded = base64_encode($payload);
        
        $signature = base64_encode(hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, JWT_SECRET, true));
        
        return $headerEncoded . '.' . $payloadEncoded . '.' . $signature;
    }
    
    /**
     * Genera un token de sesión
     */
    public static function generateSessionToken($userId) {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Verifica protección contra fuerza bruta
     */
    public static function checkBruteForce($username) {
        $key = 'brute_force_' . md5($username);
        $file = sys_get_temp_dir() . '/' . $key;
        
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            
            if ($data && $data['attempts'] >= 5 && (time() - $data['last_attempt']) < 900) { // 15 minutos
                Logger::security('Brute force attempt blocked', ['username' => $username]);
                Response::tooManyRequests('Demasiados intentos de login. Intenta nuevamente en 15 minutos.');
            }
        }
    }
    
    /**
     * Registra un intento de login fallido
     */
    public static function recordFailedLogin($username) {
        $key = 'brute_force_' . md5($username);
        $file = sys_get_temp_dir() . '/' . $key;
        
        $data = ['attempts' => 1, 'last_attempt' => time()];
        
        if (file_exists($file)) {
            $existing = json_decode(file_get_contents($file), true);
            if ($existing && (time() - $existing['last_attempt']) < 900) {
                $data['attempts'] = $existing['attempts'] + 1;
            }
        }
        
        file_put_contents($file, json_encode($data));
    }
    
    /**
     * Limpia los intentos de login fallidos
     */
    public static function clearLoginAttempts($username) {
        $key = 'brute_force_' . md5($username);
        $file = sys_get_temp_dir() . '/' . $key;
        
        if (file_exists($file)) {
            unlink($file);
        }
    }
}
