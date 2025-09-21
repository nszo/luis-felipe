<?php
/**
 * SCHEMA SYNCHRONIZATION - Sistema de sincronización automática de esquemas SEGURO
 *
 * IMPORTANTE: Este archivo SOLO debe ejecutarse desde línea de comandos (CLI)
 * Expone información sensible de la estructura de la base de datos
 *
 * Este archivo usa ReflectionClass para leer las entidades PHP y sincronizar
 * automáticamente la base de datos. No borra columnas, solo crea y agrega.
 */

// SEGURIDAD: Solo permitir ejecución desde CLI
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('❌ ACCESO DENEGADO: Este script solo puede ejecutarse desde línea de comandos por seguridad.');
}

// Definir acceso seguro para db.php
define('SECURE_ACCESS', true);

require_once __DIR__ . '/db.php';

class SchemaManager {
    private $db;
    private $entitiesPath;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->entitiesPath = __DIR__ . '/entities';
    }

    /**
     * Sincroniza todas las entidades con la base de datos
     */
    public function syncAll($force = false) {
        echo "🔄 Iniciando sincronización de esquemas...\n\n";

        // Verificar si ya está configurado (a menos que se fuerce)
        if (!$force && $this->isAlreadyConfigured()) {
            echo "✅ La base de datos ya está configurada correctamente.\n";
            echo "💡 Si necesitas forzar la sincronización, usa: php schema.php --force\n\n";
            return;
        }

        $entityFiles = $this->getEntityFiles();

        if (empty($entityFiles)) {
            echo "⚠️  No se encontraron entidades en: {$this->entitiesPath}\n";
            return;
        }

        foreach ($entityFiles as $file) {
            $this->syncEntity($file);
            echo "\n";
        }

        echo "✅ Sincronización completada!\n";
    }

    /**
     * Verifica si la base de datos ya está configurada
     */
    private function isAlreadyConfigured() {
        try {
            // Verificar si las tablas principales existen
            $requiredTables = ['users', 'transactions', 'goals', 'achievements', 'notifications', 'tickets'];
            $existingTables = [];
            
            foreach ($requiredTables as $table) {
                if ($this->db->tableExists($table)) {
                    $existingTables[] = $table;
                }
            }
            
            // Si todas las tablas existen, consideramos que está configurado
            if (count($existingTables) === count($requiredTables)) {
                echo "📊 Tablas encontradas: " . implode(', ', $existingTables) . "\n";
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            // Si hay error, asumimos que no está configurado
            return false;
        }
    }

    /**
     * Obtiene todos los archivos de entidades
     */
    private function getEntityFiles() {
        $files = [];
        if (is_dir($this->entitiesPath)) {
            $items = scandir($this->entitiesPath);
            foreach ($items as $item) {
                if (pathinfo($item, PATHINFO_EXTENSION) === 'php') {
                    $files[] = $item;
                }
            }
        }
        return $files;
    }

    /**
     * Sincroniza una entidad específica con la base de datos
     */
    private function syncEntity($entityFile) {
        $className = pathinfo($entityFile, PATHINFO_FILENAME);
        $filePath = $this->entitiesPath . '/' . $entityFile;

        echo "📋 Procesando entidad: {$className}\n";

        // Incluir el archivo de la entidad
        require_once $filePath;

        if (!class_exists($className)) {
            echo "❌ Clase {$className} no encontrada\n";
            return;
        }

        // Usar ReflectionClass para analizar la entidad
        $reflection = new ReflectionClass($className);
        $properties = $this->extractProperties($reflection);

        if (empty($properties)) {
            echo "⚠️  No se encontraron propiedades públicas en {$className}\n";
            return;
        }

        // Obtener nombre de la tabla
        $tableName = $this->getTableName($className, $reflection);

        // Sincronizar con la base de datos
        $this->syncTable($tableName, $properties);
    }

    /**
     * Extrae las propiedades públicas y sus tipos de una clase
     */
    private function extractProperties(ReflectionClass $reflection) {
        $properties = [];
        $publicProperties = $reflection->getProperties(ReflectionProperty::IS_PUBLIC);

        foreach ($publicProperties as $property) {
            $propertyName = $property->getName();
            $docComment = $property->getDocComment();

            // Extraer información del tipo desde el comentario @type
            $typeInfo = $this->parseTypeFromDocComment($docComment);

            $properties[$propertyName] = $typeInfo;

            echo "   - {$propertyName}: {$typeInfo['sql']}\n";
        }

        return $properties;
    }

    /**
     * Parsea la información de tipo desde el comentario de documentación
     */
    private function parseTypeFromDocComment($docComment) {
        $typeInfo = [
            'type' => 'varchar(255)',
            'nullable' => true,
            'default' => null,
            'sql' => 'VARCHAR(255)'
        ];

        if ($docComment) {
            // Buscar @type en el comentario
            if (preg_match('/@type\s+([^\n\r]+)/', $docComment, $matches)) {
                $typeDefinition = trim($matches[1]);
                $typeInfo = $this->parseTypeDefinition($typeDefinition);
            }
        }

        return $typeInfo;
    }

    /**
     * Convierte la definición de tipo en SQL válido
     */
    private function parseTypeDefinition($typeDefinition) {
        $sql = strtoupper($typeDefinition);
        $nullable = !stripos($typeDefinition, 'not null');
        $default = null;

        // Mapeo de tipos PHP a SQL
        $typeMap = [
            'INT' => 'INT',
            'INTEGER' => 'INT',
            'STRING' => 'VARCHAR(255)',
            'TEXT' => 'TEXT',
            'BOOL' => 'BOOLEAN',
            'BOOLEAN' => 'BOOLEAN',
            'FLOAT' => 'FLOAT',
            'DOUBLE' => 'DOUBLE',
            'DECIMAL' => 'DECIMAL(10,2)',
            'DATE' => 'DATE',
            'DATETIME' => 'DATETIME',
            'TIMESTAMP' => 'TIMESTAMP',
            'TIME' => 'TIME',
            'JSON' => 'JSON'
        ];

        // Aplicar mapeo si es necesario (solo si no tiene parámetros)
        foreach ($typeMap as $phpType => $sqlType) {
            if (stripos($sql, $phpType) === 0 && !preg_match('/' . $phpType . '\s*\(/', $sql)) {
                $sql = str_ireplace($phpType, $sqlType, $sql);
                break;
            }
        }

        // Corregir errores comunes de tipeo
        $sql = str_ireplace('BOOLEANEAN', 'BOOLEAN', $sql);

        // Extraer valor por defecto
        if (preg_match('/default\s+([^\s]+)/i', $sql, $matches)) {
            $default = $matches[1];
        }

        return [
            'type' => $typeDefinition,
            'nullable' => $nullable,
            'default' => $default,
            'sql' => $sql
        ];
    }

    /**
     * Obtiene el nombre de la tabla para una entidad
     */
    private function getTableName($className, ReflectionClass $reflection) {
        // Intentar usar el método estático getTableName() si existe
        if ($reflection->hasMethod('getTableName')) {
            $method = $reflection->getMethod('getTableName');
            if ($method->isStatic()) {
                return $method->invoke(null);
            }
        }

        // Por defecto, pluralizar el nombre de la clase en minúsculas
        return strtolower($className) . 's';
    }

    /**
     * Sincroniza una tabla con las propiedades definidas
     */
    private function syncTable($tableName, $properties) {
        if ($this->db->tableExists($tableName)) {
            echo "   📊 Tabla '{$tableName}' existe, verificando columnas...\n";
            $this->updateTable($tableName, $properties);
        } else {
            echo "   🆕 Creando tabla '{$tableName}'...\n";
            $this->createTable($tableName, $properties);
        }
    }

    /**
     * Crea una nueva tabla con las propiedades especificadas
     */
    private function createTable($tableName, $properties) {
        $columns = [];
        $primaryKeys = [];

        foreach ($properties as $name => $info) {
            $sql = $info['sql'];

            // Detectar clave primaria
            if (stripos($sql, 'PRIMARY') !== false) {
                $primaryKeys[] = $name;
                $sql = str_ireplace(['PRIMARY', 'primary'], '', $sql);

                // Para PRIMARY KEY con AUTO_INCREMENT, agregarlo directamente
                if (stripos($sql, 'AUTO_INCREMENT') !== false) {
                    $sql = trim($sql) . ' PRIMARY KEY';
                }
            }

            // Limpiar SQL duplicado o malformado
            $sql = trim($sql);
            $sql = preg_replace('/\s+/', ' ', $sql); // Múltiples espacios a uno solo

            $columns[$name] = $sql;
        }

        // Solo agregar PRIMARY KEY separado si no hay AUTO_INCREMENT
        $hasAutoIncrement = false;
        foreach ($columns as $sql) {
            if (stripos($sql, 'AUTO_INCREMENT') !== false) {
                $hasAutoIncrement = true;
                break;
            }
        }

        if (!empty($primaryKeys) && !$hasAutoIncrement) {
            $columns['_primary'] = "PRIMARY KEY (`" . implode('`, `', $primaryKeys) . "`)";
        }

        $this->db->createTable($tableName, $columns);
    }

    /**
     * Actualiza una tabla existente agregando columnas nuevas
     */
    private function updateTable($tableName, $properties) {
        $existingColumns = $this->db->getTableColumns($tableName);
        $newColumns = [];

        foreach ($properties as $name => $info) {
            if (!isset($existingColumns[$name])) {
                $newColumns[$name] = $info;
            }
        }

        if (empty($newColumns)) {
            echo "   ✅ Tabla '{$tableName}' está actualizada\n";
        } else {
            echo "   🔧 Agregando " . count($newColumns) . " columna(s) nueva(s)...\n";
            foreach ($newColumns as $name => $info) {
                $columnDef = $info['sql'];
                // Remover PRIMARY y AUTO_INCREMENT para columnas agregadas posteriormente
                $columnDef = str_ireplace(['PRIMARY', 'primary', 'AUTO_INCREMENT', 'auto_increment'], '', $columnDef);
                $columnDef = trim($columnDef);

                $this->db->addColumn($tableName, $name, $columnDef);
            }
        }
    }
}

// ========================================
// EJECUTAR SINCRONIZACIÓN
// ========================================

// Verificar si se ejecuta desde línea de comandos
if (php_sapi_name() === 'cli') {
    echo "\n";
    echo "==========================================\n";
    echo "  SCHEMA SYNCHRONIZATION - AHORRA OINK\n";
    echo "==========================================\n\n";

    // Verificar parámetros de línea de comandos
    $force = in_array('--force', $argv);
    
    if ($force) {
        echo "🔧 Modo forzado activado - sincronizando sin verificar estado previo\n\n";
    }

    try {
        $schemaManager = new SchemaManager();
        $schemaManager->syncAll($force);

        echo "\n==========================================\n";
        echo "✅ Proceso completado exitosamente!\n";
        echo "==========================================\n\n";

    } catch (Exception $e) {
        echo "\n==========================================\n";
        echo "❌ Error durante la sincronización:\n";
        echo $e->getMessage() . "\n";
        echo "==========================================\n\n";
        exit(1);
    }
} else {
    echo "⚠️ Este script debe ejecutarse desde línea de comandos:\n";
    echo "php schema.php [--force]\n";
}
