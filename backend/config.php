<?php
/**
 * CONFIGURACIÓN CENTRALIZADA DEL BACKEND - AHORRA OINK
 * 
 * Este archivo controla TODA la configuración del backend.
 * Solo necesitas cambiar ENVIRONMENT aquí y todo se actualiza automáticamente.
 * 
 * VERSIÓN MEJORADA CON SEGURIDAD AVANZADA
 */

// ========================================
// CONFIGURACIÓN DEL ENTORNO
// ========================================
// INSTRUCCIONES PARA HOSTING COMPARTIDO:
// 1. En local: deja 'local'
// 2. En Hostinger: cambia a 'production' y actualiza las credenciales abajo

define('ENVIRONMENT', 'local'); // ← CAMBIAR A 'production' EN HOSTINGER

// ========================================
// CONFIGURACIÓN DE SEGURIDAD
// ========================================

// Configuración de sesiones seguras
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', ENVIRONMENT === 'production' ? 1 : 0);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

// Configuración de errores según entorno
if (ENVIRONMENT === 'production') {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
} else {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}

// Headers de seguridad básicos (CORS se maneja en core/Cors.php)
if (!headers_sent() && php_sapi_name() !== 'cli') {
    // Solo headers que no están en CORS
    if (ENVIRONMENT === 'production') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

// ========================================
// CONFIGURACIÓN DE BASE DE DATOS
// ========================================
switch (ENVIRONMENT) {
    case 'production':
        // CONFIGURACIÓN PARA HOSTINGER - ACTUALIZAR CON TUS DATOS:
        $db_host = 'localhost';                    // Normalmente localhost en Hostinger
        $db_name = 'u123456789_ahorraoink';        // ← TU BASE DE DATOS DE HOSTINGER
        $db_user = 'u123456789_user';             // ← TU USUARIO DE BD DE HOSTINGER
        $db_pass = 'TU_PASSWORD_HOSTINGER_AQUI';  // ← TU PASSWORD DE BD DE HOSTINGER
        $api_url = 'https://tudominio.com/backend/api';    // ← TU DOMINIO
        $frontend_url = 'https://tudominio.com';           // ← TU DOMINIO
        break;
        
    case 'staging':
        // Configuración para staging
        $db_host = 'localhost';
        $db_name = 'staging_ahorraoink';
        $db_user = 'staging_user';
        $db_pass = getenv('DB_PASSWORD_STAGING') ?: 'staging_password';
        $api_url = 'https://staging.your-domain.com/backend/api';
        $frontend_url = 'https://staging.your-domain.com';
        break;
        
    case 'local':
    default:
        // Configuración para desarrollo local
        $db_host = 'localhost';
        $db_name = 'ahorra_oink';
        $db_user = 'root';
        $db_pass = '*963Abrete';
        $api_url = 'http://localhost:8000';
        $frontend_url = 'http://localhost:5173';
        break;
}

// ========================================
// CONSTANTES DE LA APLICACIÓN
// ========================================
define('APP_NAME', 'Ahorra Oink');
define('APP_VERSION', '1.0.0');
define('API_VERSION', 'v1');

// Configuración de base de datos
define('DB_HOST', $db_host);
define('DB_NAME', $db_name);
define('DB_USER', $db_user);
define('DB_PASS', $db_pass);

// URLs de la aplicación
define('API_URL', $api_url);
define('FRONTEND_URL', $frontend_url);

// Configuración de JWT
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'ahorra-oink-super-secret-jwt-key-change-this');
define('JWT_EXPIRY', 3600); // 1 hora en segundos

// Configuración de rate limiting
define('RATE_LIMIT_REQUESTS', ENVIRONMENT === 'production' ? 100 : 1000); // requests por hora
define('RATE_LIMIT_WINDOW', 3600); // ventana en segundos

// Configuración de archivos
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']);

// ========================================
// FUNCIONES DE UTILIDAD
// ========================================

/**
 * Obtiene la configuración de la base de datos
 */
function getDatabaseConfig() {
    return [
        'host' => DB_HOST,
        'dbname' => DB_NAME,
        'username' => DB_USER,
        'password' => DB_PASS,
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ]
    ];
}

/**
 * Obtiene la URL de la API
 */
function getApiUrl() {
    return API_URL;
}

/**
 * Obtiene la URL del frontend
 */
function getFrontendUrl() {
    return FRONTEND_URL;
}

/**
 * Verifica si estamos en producción
 */
function isProduction() {
    return ENVIRONMENT === 'production';
}

/**
 * Verifica si estamos en staging
 */
function isStaging() {
    return ENVIRONMENT === 'staging';
}

/**
 * Verifica si estamos en local
 */
function isLocal() {
    return ENVIRONMENT === 'local';
}

/**
 * Obtiene información del entorno (sin datos sensibles)
 */
function getEnvironmentInfo() {
    return [
        'environment' => ENVIRONMENT,
        'app_name' => APP_NAME,
        'app_version' => APP_VERSION,
        'api_version' => API_VERSION,
        'isProduction' => isProduction(),
        'isStaging' => isStaging(),
        'isLocal' => isLocal(),
        'api_url' => API_URL,
        'frontend_url' => FRONTEND_URL,
        'database' => [
            'host' => DB_HOST,
            'database' => DB_NAME,
            'user' => DB_USER
            // NO incluir password por seguridad
        ]
    ];
}

// ========================================
// FUNCIONES DE SEGURIDAD AVANZADAS
// ========================================

/**
 * Valida y sanitiza la entrada HTTP
 */
function validateHttpRequest() {
    // Solo validar si es una petición HTTP (no CLI)
    if (php_sapi_name() === 'cli') {
        return;
    }
    
    // Validar método HTTP
    $allowedMethods = ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS', 'PATCH'];
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    
    if (!in_array($method, $allowedMethods)) {
        http_response_code(405);
        exit('Method Not Allowed');
    }
    
    // Validar Content-Type para POST/PUT/PATCH
    if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (strpos($contentType, 'application/json') === false && 
            strpos($contentType, 'multipart/form-data') === false) {
            http_response_code(400);
            exit('Bad Request: Invalid Content-Type');
        }
    }
    
    // Verificar tamaño de request
    $maxSize = MAX_FILE_SIZE;
    if (isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > $maxSize) {
        http_response_code(413);
        exit('Request Too Large');
    }
}

/**
 * Sanitiza datos de entrada
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    if (is_string($data)) {
        // Remover caracteres nulos
        $data = str_replace(chr(0), '', $data);
        
        // Trim y filtrar
        $data = trim($data);
        
        // Escapar HTML por defecto
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        
        return $data;
    }
    
    return $data;
}

/**
 * Genera un token CSRF
 */
function generateCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Valida un token CSRF
 */
function validateCSRFToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitiza mensaje de log removiendo información sensible
 */
function sanitizeLogMessage($message) {
    if (ENVIRONMENT !== 'local') {
        $sensitivePatterns = [
            '/password[=:]\s*\S+/i',
            '/token[=:]\s*\S+/i',
            '/secret[=:]\s*\S+/i',
            '/key[=:]\s*\S+/i',
            '/authorization[=:]\s*\S+/i'
        ];
        
        foreach ($sensitivePatterns as $pattern) {
            $message = preg_replace($pattern, '[REDACTED]', $message);
        }
    }
    
    return $message;
}

/**
 * Rate limiting básico
 */
function checkRateLimit($identifier = null) {
    if (!$identifier) {
        $identifier = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    $key = 'rate_limit_' . md5($identifier);
    $file = sys_get_temp_dir() . '/' . $key;
    $now = time();
    $requests = [];
    
    // Leer requests existentes
    if (file_exists($file)) {
        $data = file_get_contents($file);
        $requests = json_decode($data, true) ?: [];
    }
    
    // Filtrar requests dentro de la ventana
    $requests = array_filter($requests, function($timestamp) use ($now) {
        return ($now - $timestamp) < RATE_LIMIT_WINDOW;
    });
    
    // Verificar límite
    if (count($requests) >= RATE_LIMIT_REQUESTS) {
        http_response_code(429);
        exit('Too Many Requests');
    }
    
    // Agregar request actual
    $requests[] = $now;
    file_put_contents($file, json_encode($requests));
}

// ========================================
// INICIALIZACIÓN AUTOMÁTICA
// ========================================

// Aplicar validaciones de seguridad solo en peticiones HTTP
if (php_sapi_name() !== 'cli') {
    validateHttpRequest();
    
    // Aplicar rate limiting en producción
    if (isProduction()) {
        checkRateLimit();
    }
}

// Log del entorno (solo en desarrollo)
if (isLocal()) {
    error_log("Ahorra Oink - Environment: " . ENVIRONMENT);
}

?>
