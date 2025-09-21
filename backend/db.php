<?php
/**
 * DATABASE CONNECTION - Sistema de conexión PDO SEGURO
 *
 * Conexión segura usando configuración centralizada
 * NO expone credenciales hardcodeadas
 */

// Cargar configuración segura
require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $connection;

    // Configuración desde config.php (seguro)
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $charset = 'utf8mb4';

    private function __construct() {
        // Solo permitir ejecución desde CLI o incluir desde archivos seguros
        if (php_sapi_name() !== 'cli' && !defined('SECURE_ACCESS')) {
            die('❌ Acceso denegado: Solo desde CLI o archivos autorizados');
        }

        // Cargar credenciales desde config.php (seguro)
        $this->host = DB_HOST;
        $this->dbname = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;

        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset} COLLATE utf8mb4_unicode_ci"
            ];

            $this->connection = new PDO($dsn, $this->username, $this->password, $options);

            if (php_sapi_name() === 'cli') {
                echo "✅ Conexión a la base de datos establecida\n";
            }

        } catch (PDOException $e) {
            // En producción, no exponer detalles del error
            if (isProduction()) {
                error_log("Database connection error: " . $e->getMessage());
                die("❌ Error de conexión a la base de datos");
            } else {
                die("❌ Error de conexión: " . $e->getMessage() . "\n");
            }
        }
    }

    /**
     * Obtiene la instancia singleton de la base de datos
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Obtiene la conexión PDO
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Ejecuta una consulta y devuelve el resultado
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("Error en consulta: " . $e->getMessage());
        }
    }

    /**
     * Obtiene el último ID insertado
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }

    /**
     * Verifica si una tabla existe en la base de datos
     */
    public function tableExists($tableName) {
        try {
            $sql = "SELECT 1 FROM information_schema.tables
                    WHERE table_schema = ? AND table_name = ? LIMIT 1";
            $stmt = $this->query($sql, [$this->dbname, $tableName]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Obtiene las columnas existentes de una tabla
     */
    public function getTableColumns($tableName) {
        try {
            $sql = "SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT
                    FROM information_schema.columns
                    WHERE table_schema = ? AND table_name = ?";
            $stmt = $this->query($sql, [$this->dbname, $tableName]);

            $columns = [];
            while ($row = $stmt->fetch()) {
                $columns[$row['COLUMN_NAME']] = [
                    'type' => $row['DATA_TYPE'],
                    'nullable' => $row['IS_NULLABLE'] === 'YES',
                    'default' => $row['COLUMN_DEFAULT']
                ];
            }
            return $columns;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Crea una tabla con las columnas especificadas
     */
    public function createTable($tableName, $columns) {
        $columnDefinitions = [];

        foreach ($columns as $name => $definition) {
            // Si la definición ya incluye el nombre de la columna, no lo duplicamos
            if (strpos($definition, '`') === 0) {
                $columnDefinitions[] = $definition;
            } else {
                $columnDefinitions[] = "`{$name}` {$definition}";
            }
        }

        $sql = "CREATE TABLE `{$tableName}` (" .
               implode(', ', $columnDefinitions) .
               ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $this->query($sql);
        echo "✅ Tabla '{$tableName}' creada exitosamente\n";
    }

    /**
     * Agrega una columna a una tabla existente
     */
    public function addColumn($tableName, $columnName, $definition) {
        $sql = "ALTER TABLE `{$tableName}` ADD COLUMN `{$columnName}` {$definition}";
        $this->query($sql);
        echo "✅ Columna '{$columnName}' agregada a la tabla '{$tableName}'\n";
    }
}

/**
 * Función helper para obtener la conexión de forma rápida
 */
function getDB() {
    return Database::getInstance();
}

/**
 * Función helper para obtener la conexión PDO directa
 */
function getPDO() {
    return Database::getInstance()->getConnection();
}
