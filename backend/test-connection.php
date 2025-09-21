<?php
/**
 * Script de prueba para verificar la conexión a la base de datos
 */

echo "🔍 Probando conexión a la base de datos...\n\n";

try {
    // Cargar configuración
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/db.php';
    
    echo "✅ Configuración cargada correctamente\n";
    echo "📊 Entorno: " . ENVIRONMENT . "\n";
    echo "🗄️  Base de datos: " . DB_NAME . "\n";
    echo "👤 Usuario: " . DB_USER . "\n";
    echo "🌐 Host: " . DB_HOST . "\n\n";
    
    // Probar conexión
    $db = Database::getInstance();
    echo "✅ Conexión a la base de datos establecida\n";
    
    // Verificar tablas
    $tables = ['users', 'transactions', 'goals', 'achievements', 'notifications', 'tickets'];
    echo "\n📋 Verificando tablas:\n";
    
    foreach ($tables as $table) {
        if ($db->tableExists($table)) {
            echo "  ✅ Tabla '$table' existe\n";
        } else {
            echo "  ❌ Tabla '$table' NO existe\n";
        }
    }
    
    // Verificar usuarios
    echo "\n👥 Verificando usuarios:\n";
    $sql = "SELECT COUNT(*) as count FROM users";
    $stmt = $db->query($sql);
    $result = $stmt->fetch();
    echo "  📊 Total de usuarios: " . $result['count'] . "\n";
    
    if ($result['count'] > 0) {
        $sql = "SELECT username, role FROM users LIMIT 5";
        $stmt = $db->query($sql);
        $users = $stmt->fetchAll();
        
        echo "  👤 Usuarios encontrados:\n";
        foreach ($users as $user) {
            echo "    - {$user['username']} ({$user['role']})\n";
        }
    }
    
    echo "\n🎉 ¡Prueba completada exitosamente!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "📁 Archivo: " . $e->getFile() . "\n";
    echo "📍 Línea: " . $e->getLine() . "\n";
}
?>
