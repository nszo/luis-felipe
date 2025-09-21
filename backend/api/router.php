<?php
/**
 * Router API - Sistema de ruteo mejorado y modular
 *
 * Este archivo maneja el ruteo de forma más organizada,
 * separando endpoints en archivos individuales
 */

class ApiRouter {
    private $routes = [];
    private $middlewares = [];

    public function __construct() {
        $this->initializeRoutes();
    }

    /**
     * Inicializa las rutas disponibles
     */
    private function initializeRoutes() {
        // Rutas de autenticación
        $this->routes['auth'] = [
            'login' => ['POST', 'auth/login.php'],
            'register' => ['POST', 'auth/register.php'],
            'logout' => ['POST', 'auth/logout.php'],
            'refresh' => ['POST', 'auth/refresh.php'],
            'me' => ['GET', 'auth/me.php'],
            'forgot-password' => ['POST', 'auth/forgot-password.php'],
            'reset-password' => ['POST', 'auth/reset-password.php']
        ];

        // Rutas de usuarios (requieren autenticación)
        $this->routes['users'] = [
            '' => ['GET', 'users/index.php'],
            'create' => ['POST', 'users/create.php'],
            '{id}' => ['GET', 'users/show.php'],
            '{id}/update' => ['PUT', 'users/update.php'],
            '{id}/delete' => ['DELETE', 'users/delete.php'],
            'profile' => ['GET', 'users/profile.php'],
            'profile/update' => ['PUT', 'users/profile-update.php'],
            'change-password' => ['POST', 'users/change-password.php']
        ];

        // Rutas de transacciones (requieren autenticación)
        $this->routes['transactions'] = [
            '' => ['GET', 'transactions/index.php'],
            'create' => ['POST', 'transactions/create.php'],
            'stats' => ['GET', 'transactions/stats.php'],
            'categories' => ['GET', 'transactions/categories.php'],
            '{id}' => ['GET', 'transactions/show.php'],
            '{id}/update' => ['PUT', 'transactions/update.php'],
            '{id}/delete' => ['DELETE', 'transactions/delete.php']
        ];

        // Rutas de metas (requieren autenticación)
        $this->routes['goals'] = [
            '' => ['GET', 'goals/index.php'],
            'create' => ['POST', 'goals/create.php'],
            '{id}' => ['GET', 'goals/show.php'],
            '{id}/update' => ['PUT', 'goals/update.php'],
            '{id}/delete' => ['DELETE', 'goals/delete.php']
        ];

        // Rutas de logros (requieren autenticación)
        $this->routes['achievements'] = [
            '' => ['GET', 'achievements/index.php'],
            '{id}' => ['GET', 'achievements/show.php']
        ];

        // Rutas de notificaciones (requieren autenticación)
        $this->routes['notifications'] = [
            '' => ['GET', 'notifications/index.php'],
            'mark-read' => ['POST', 'notifications/mark-read.php'],
            'mark-all-read' => ['POST', 'notifications/mark-all-read.php'],
            '{id}' => ['GET', 'notifications/show.php'],
            '{id}/delete' => ['DELETE', 'notifications/delete.php']
        ];

        // Rutas de soporte (requieren autenticación)
        $this->routes['support'] = [
            'tickets' => ['GET', 'support/tickets.php'],
            'tickets/create' => ['POST', 'support/tickets-create.php'],
            'tickets/{id}' => ['GET', 'support/tickets-show.php']
        ];

        // Rutas protegidas (requieren admin)
        $this->routes['admin'] = [
            'users' => ['GET', 'admin/users.php'],
            'users/create' => ['POST', 'admin/users-create.php'],
            'users/{id}/update' => ['PUT', 'admin/users-update.php'],
            'users/{id}/delete' => ['DELETE', 'admin/users-delete.php'],
            'tickets' => ['GET', 'admin/tickets.php'],
            'tickets/{id}/respond' => ['POST', 'admin/tickets-respond.php'],
            'stats' => ['GET', 'admin/stats.php'],
            'logs' => ['GET', 'admin/logs.php']
        ];

        // Rutas del sistema
        $this->routes['system'] = [
            'health' => ['GET', 'system/health.php'],
            'welcome' => ['GET', 'system/welcome.php']
        ];
    }

    /**
     * Procesa la request y ejecuta el endpoint apropiado
     */
    public function handle($path, $method) {
        // Remover prefijos
        $path = ltrim($path, '/');
        $parts = explode('/', $path);

        if (empty($parts[0])) {
            return $this->handleRoot();
        }

        $module = $parts[0]; // auth, users, transactions, etc.
        $action = implode('/', array_slice($parts, 1)); // El resto de la ruta después del módulo

        // Verificar si el módulo existe
        if (!isset($this->routes[$module])) {
            $this->notFound("Módulo '$module' no encontrado");
            return;
        }

        // Buscar la ruta específica
        $route = $this->findRoute($module, $action, $method, $parts);

        if (!$route) {
            $this->methodNotAllowed("Método $method no permitido para esta ruta");
            return;
        }

        // Aplicar middlewares según el módulo
        $this->applyMiddlewares($module);

        // Ejecutar el endpoint
        $this->executeEndpoint($route['file'], $parts);
    }

    /**
     * Busca la ruta específica dentro del módulo
     */
    private function findRoute($module, $action, $method, $parts) {
        $routes = $this->routes[$module];

        // Ruta exacta
        if (isset($routes[$action])) {
            $route = $routes[$action];
            if ($route[0] === $method) {
                return ['file' => $route[1], 'params' => []];
            }
        }

        // Ruta con parámetros {id}
        foreach ($routes as $pattern => $route) {
            if (strpos($pattern, '{') !== false) {
                $regex = str_replace('{id}', '(\d+)', $pattern);
                $fullPattern = '/^' . str_replace('/', '\/', $regex) . '$/';

                if (preg_match($fullPattern, $action, $matches)) {
                    if ($route[0] === $method) {
                        return [
                            'file' => $route[1],
                            'params' => array_slice($matches, 1)
                        ];
                    }
                }
            }
        }

        // Ruta raíz del módulo
        if (empty($action) && isset($routes[''])) {
            $route = $routes[''];
            if ($route[0] === $method) {
                return ['file' => $route[1], 'params' => []];
            }
        }

        return null;
    }

    /**
     * Aplica middlewares según el módulo
     */
    private function applyMiddlewares($module) {
        switch ($module) {
            case 'users':
            case 'transactions':
            case 'goals':
            case 'achievements':
            case 'notifications':
            case 'support':
            case 'admin':
                // Requiere autenticación
                require_once __DIR__ . '/../middlewares/Auth.php';
                $user = Auth::require();
                $_REQUEST['auth_user'] = $user;

                // Admin requiere permisos especiales
                if ($module === 'admin') {
                    Auth::requireAdmin();
                }
                break;

            case 'auth':
                // Solo validaciones de seguridad básicas
                break;

            case 'system':
                // Sin middleware especial
                break;
        }
    }

    /**
     * Ejecuta el archivo del endpoint
     */
    private function executeEndpoint($file, $parts) {
        $fullPath = __DIR__ . '/endpoints/' . $file;

        if (!file_exists($fullPath)) {
            $this->notFound("Endpoint no implementado: $file");
            return;
        }

        // Pasar parámetros al endpoint
        $_REQUEST['url_parts'] = $parts;

        // Ejecutar el endpoint
        include $fullPath;
    }

    /**
     * Maneja la ruta raíz
     */
    private function handleRoot() {
        include __DIR__ . '/endpoints/system/welcome.php';
    }

    /**
     * Respuesta 404
     */
    private function notFound($message = 'Endpoint no encontrado') {
        require_once __DIR__ . '/../core/Response.php';
        Response::notFound($message);
    }

    /**
     * Respuesta 405
     */
    private function methodNotAllowed($message = 'Método no permitido') {
        require_once __DIR__ . '/../core/Response.php';
        Response::error($message, 405);
    }
}
?>
