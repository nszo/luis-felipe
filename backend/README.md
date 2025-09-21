# Backend - Ahorra Oink

Backend API para la aplicación de gestión de ahorros "Ahorra Oink" desarrollado en PHP con MySQL.

## Características

- ✅ API RESTful con autenticación JWT
- ✅ Base de datos MySQL con esquemas automáticos
- ✅ Sistema de usuarios y roles (admin/user)
- ✅ Gestión de transacciones (ingresos/gastos)
- ✅ Sistema de metas de ahorro
- ✅ Logros y notificaciones
- ✅ Sistema de tickets de soporte
- ✅ Logging y seguridad avanzada
- ✅ CORS configurado para desarrollo y producción

## Requisitos

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Extensiones PHP: PDO, PDO_MySQL, JSON, OpenSSL

## Instalación

### 1. Configurar la base de datos

1. Crear una base de datos MySQL:
```sql
CREATE DATABASE ahorra_oink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Crear un usuario para la aplicación:
```sql
CREATE USER 'ahorra_user'@'localhost' IDENTIFIED BY 'tu_password_seguro';
GRANT ALL PRIVILEGES ON ahorra_oink.* TO 'ahorra_user'@'localhost';
FLUSH PRIVILEGES;
```

### 2. Configurar la aplicación

1. Editar `config.php` y actualizar las credenciales de la base de datos:
```php
define('ENVIRONMENT', 'local'); // Cambiar a 'production' para producción

// En la sección 'local':
$db_host = 'localhost';
$db_name = 'ahorra_oink';
$db_user = 'ahorra_user';
$db_pass = 'tu_password_seguro';
```

2. Configurar el servidor web para apuntar a la carpeta `backend/`

### 3. Inicializar la base de datos

Ejecutar desde la línea de comandos en la carpeta `backend/`:

```bash
# Crear las tablas automáticamente
php schema.php

# Poblar con datos de ejemplo
php seeds/index.php
```

### 4. Configurar el servidor web

#### Apache
Crear un archivo `.htaccess` en la carpeta `backend/`:
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ api/index.php [QSA,L]
```

#### Nginx
```nginx
location /api/ {
    try_files $uri $uri/ /api/index.php?$query_string;
}
```

## Uso

### Endpoints principales

- `GET /api/` - Información de la API
- `POST /api/auth/login` - Iniciar sesión
- `POST /api/auth/register` - Registrar usuario
- `GET /api/auth/me` - Obtener usuario actual
- `GET /api/transactions` - Obtener transacciones
- `POST /api/transactions/create` - Crear transacción
- `GET /api/transactions/stats` - Estadísticas de transacciones

### Autenticación

La API usa JWT (JSON Web Tokens) para la autenticación. Incluir el token en el header:
```
Authorization: Bearer <token>
```

### Usuarios por defecto

Después de ejecutar los seeds, tendrás estos usuarios:

- **Admin**: `admin` / `abretecesamo`
- **Usuario de prueba**: `usuario_prueba` / `password123`

## Estructura del proyecto

```
backend/
├── api/
│   ├── endpoints/          # Endpoints de la API
│   │   ├── auth/          # Autenticación
│   │   ├── users/         # Gestión de usuarios
│   │   ├── transactions/  # Transacciones
│   │   ├── goals/         # Metas de ahorro
│   │   ├── admin/         # Panel de administración
│   │   └── system/        # Sistema y salud
│   ├── index.php          # Punto de entrada de la API
│   └── router.php         # Router de la API
├── core/                  # Clases principales
│   ├── Database.php       # Conexión a la base de datos
│   ├── Response.php       # Manejo de respuestas HTTP
│   ├── Cors.php          # Configuración CORS
│   └── Logger.php        # Sistema de logging
├── entities/              # Entidades de la base de datos
├── middlewares/           # Middlewares (Auth, etc.)
├── security/              # Validadores y seguridad
├── seeds/                 # Datos iniciales
├── logs/                  # Archivos de log
├── config.php             # Configuración principal
├── db.php                 # Clase de base de datos
├── schema.php             # Sincronización de esquemas
└── README.md              # Este archivo
```

## Desarrollo

### Agregar nuevos endpoints

1. Crear el archivo en `api/endpoints/[modulo]/[accion].php`
2. Agregar la ruta en `api/router.php`
3. Implementar la lógica del endpoint

### Agregar nuevas entidades

1. Crear la clase en `entities/[Entidad].php`
2. Ejecutar `php schema.php` para sincronizar la base de datos

### Logs

Los logs se guardan en la carpeta `logs/`:
- `app-YYYY-MM-DD.log` - Logs generales
- `auth-YYYY-MM-DD.log` - Logs de autenticación
- `api-YYYY-MM-DD.log` - Logs de la API
- `security-YYYY-MM-DD.log` - Logs de seguridad

## Producción

### Configuración para producción

1. Cambiar `ENVIRONMENT` a `'production'` en `config.php`
2. Actualizar las credenciales de la base de datos
3. Configurar el dominio en `$api_url` y `$frontend_url`
4. Configurar HTTPS y certificados SSL
5. Configurar el servidor web para servir la API

### Seguridad

- Las contraseñas se hashean con `password_hash()`
- Los tokens JWT tienen expiración
- Rate limiting en producción
- Validación de entrada en todos los endpoints
- Logs de seguridad para auditoría

## Troubleshooting

### Error de conexión a la base de datos
- Verificar credenciales en `config.php`
- Verificar que MySQL esté ejecutándose
- Verificar que la base de datos existe

### Error 404 en endpoints
- Verificar configuración del servidor web
- Verificar que el archivo `.htaccess` esté presente (Apache)
- Verificar configuración de Nginx

### Error de permisos
- Verificar permisos de la carpeta `logs/`
- Verificar permisos de archivos PHP

## Soporte

Para soporte técnico, crear un ticket en el sistema de soporte de la aplicación o contactar al administrador del sistema.
