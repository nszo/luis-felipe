<?php
/**
 * Servidor de desarrollo para Ahorra Oink Backend
 * 
 * Ejecutar con: php start-dev.php
 * Luego acceder a: http://localhost:8000
 */

echo "🚀 Iniciando servidor de desarrollo para Ahorra Oink Backend...\n";
echo "📡 Servidor disponible en: http://localhost:8000\n";
echo "🔗 API disponible en: http://localhost:8000/api\n";
echo "📚 Documentación: http://localhost:8000/api\n";
echo "\n";
echo "Presiona Ctrl+C para detener el servidor\n";
echo "==========================================\n\n";

// Iniciar servidor de desarrollo
$command = "php -S localhost:8000 -t " . __DIR__;
passthru($command);
?>
