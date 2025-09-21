<?php
/**
 * SEEDS - Inicialización de datos por defecto
 *
 * Este archivo crea datos iniciales para la aplicación
 */

// SEGURIDAD: Solo permitir ejecución desde CLI
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('❌ ACCESO DENEGADO: Este script solo puede ejecutarse desde línea de comandos por seguridad.');
}

// Definir acceso seguro para db.php
define('SECURE_ACCESS', true);

require_once __DIR__ . '/../db.php';

class Seeder {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Ejecuta todos los seeds
     */
    public function run() {
        echo "🌱 Iniciando seeds...\n\n";

        $this->seedUsers();
        $this->seedTransactions();
        $this->seedGoals();
        $this->seedNotifications();

        echo "\n✅ Seeds completados!\n";
    }

    /**
     * Crea usuarios por defecto
     */
    private function seedUsers() {
        echo "👤 Creando usuarios por defecto...\n";

        // Verificar si ya existen usuarios
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch()['count'];

        if ($count > 0) {
            echo "   ⚠️  Ya existen usuarios en la base de datos\n";
            return;
        }

        // Usuario administrador por defecto
        $adminPassword = password_hash('*963Abrete', PASSWORD_DEFAULT);
        $adminSettings = json_encode([
            'notifications' => true,
            'currency' => 'USD',
            'theme' => 'light'
        ]);
        $adminStats = json_encode([
            'totalSavings' => 0,
            'totalIncome' => 0,
            'totalExpenses' => 0,
            'streak' => 0
        ]);

        $sql = "INSERT INTO users (username, email, password, firstName, lastName, role, status, settings, stats, createdAt, updatedAt) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

        $this->db->query($sql, [
            'felipe',
            'felipe@ahorraoink.com',
            $adminPassword,
            'Felipe',
            'Administrador',
            'admin',
            'active',
            $adminSettings,
            $adminStats
        ]);

        echo "   ✅ Usuario administrador creado (felipe / *963Abrete)\n";

        // Usuario normal por defecto
        $userPassword = password_hash('12345678', PASSWORD_DEFAULT);
        $userSettings = json_encode([
            'notifications' => true,
            'currency' => 'USD',
            'theme' => 'light'
        ]);
        $userStats = json_encode([
            'totalSavings' => 0,
            'totalIncome' => 0,
            'totalExpenses' => 0,
            'streak' => 0
        ]);

        $this->db->query($sql, [
            'user',
            'user@ahorraoink.com',
            $userPassword,
            'Usuario',
            'Normal',
            'user',
            'active',
            $userSettings,
            $userStats
        ]);

        echo "   ✅ Usuario normal creado (user / 12345678)\n";
    }

    /**
     * Crea transacciones de ejemplo
     */
    private function seedTransactions() {
        echo "💰 Creando transacciones de ejemplo...\n";

        // Obtener ID del usuario normal
        $stmt = $this->db->query("SELECT id FROM users WHERE username = 'user'");
        $user = $stmt->fetch();

        if (!$user) {
            echo "   ⚠️  No se encontró usuario normal\n";
            return;
        }

        $userId = $user['id'];

        // Transacciones de ejemplo
        $transactions = [
            ['income', 2500.00, 'Salario', 'Salario mensual', '2024-01-15'],
            ['expense', 800.00, 'Vivienda', 'Renta del mes', '2024-01-01'],
            ['expense', 300.00, 'Alimentación', 'Supermercado', '2024-01-05'],
            ['expense', 150.00, 'Transporte', 'Gasolina', '2024-01-10'],
            ['income', 500.00, 'Freelance', 'Proyecto web', '2024-01-20'],
            ['expense', 200.00, 'Entretenimiento', 'Cine y restaurante', '2024-01-25']
        ];

        $sql = "INSERT INTO transactions (userId, type, amount, category, description, date, tags, createdAt, updatedAt) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

        foreach ($transactions as $transaction) {
            $this->db->query($sql, [
                $userId,
                $transaction[0],
                $transaction[1],
                $transaction[2],
                $transaction[3],
                $transaction[4],
                json_encode([])
            ]);
        }

        echo "   ✅ " . count($transactions) . " transacciones de ejemplo creadas\n";
    }

    /**
     * Crea metas de ejemplo
     */
    private function seedGoals() {
        echo "🎯 Creando metas de ejemplo...\n";

        // Obtener ID del usuario normal
        $stmt = $this->db->query("SELECT id FROM users WHERE username = 'user'");
        $user = $stmt->fetch();

        if (!$user) {
            echo "   ⚠️  No se encontró usuario normal\n";
            return;
        }

        $userId = $user['id'];

        // Metas de ejemplo
        $goals = [
            ['Vacaciones de verano', 'Ahorrar para viajar a Europa', 5000.00, 1200.00, '2024-06-01'],
            ['Fondo de emergencia', 'Tener 3 meses de gastos cubiertos', 3000.00, 800.00, '2024-12-31'],
            ['Nueva computadora', 'MacBook Pro para trabajo', 2500.00, 0.00, '2024-08-15']
        ];

        $sql = "INSERT INTO goals (userId, title, description, targetAmount, currentAmount, deadline, status, createdAt, updatedAt) 
                VALUES (?, ?, ?, ?, ?, ?, 'active', NOW(), NOW())";

        foreach ($goals as $goal) {
            $this->db->query($sql, [
                $userId,
                $goal[0],
                $goal[1],
                $goal[2],
                $goal[3],
                $goal[4]
            ]);
        }

        echo "   ✅ " . count($goals) . " metas de ejemplo creadas\n";
    }

    /**
     * Crea notificaciones de ejemplo
     */
    private function seedNotifications() {
        echo "🔔 Creando notificaciones de ejemplo...\n";

        // Obtener ID del usuario normal
        $stmt = $this->db->query("SELECT id FROM users WHERE username = 'user'");
        $user = $stmt->fetch();

        if (!$user) {
            echo "   ⚠️  No se encontró usuario normal\n";
            return;
        }

        $userId = $user['id'];

        // Notificaciones de ejemplo
        $notifications = [
            ['welcome', '¡Bienvenido a Ahorra Oink!', 'Gracias por unirte a nuestra plataforma de ahorro. ¡Comienza a alcanzar tus metas financieras!'],
            ['achievement', 'Primera transacción', '¡Felicitaciones! Has registrado tu primera transacción.'],
            ['goal', 'Progreso en meta', 'Has alcanzado el 20% de tu meta "Vacaciones de verano". ¡Sigue así!']
        ];

        $sql = "INSERT INTO notifications (userId, type, title, message, status, createdAt) 
                VALUES (?, ?, ?, ?, 'unread', NOW())";

        foreach ($notifications as $notification) {
            $this->db->query($sql, [
                $userId,
                $notification[0],
                $notification[1],
                $notification[2]
            ]);
        }

        echo "   ✅ " . count($notifications) . " notificaciones de ejemplo creadas\n";
    }
}

// ========================================
// EJECUTAR SEEDS
// ========================================

// Verificar si se ejecuta desde línea de comandos
if (php_sapi_name() === 'cli') {
    echo "\n";
    echo "==========================================\n";
    echo "  SEEDS - AHORRA OINK\n";
    echo "==========================================\n\n";

    try {
        $seeder = new Seeder();
        $seeder->run();

        echo "\n==========================================\n";
        echo "✅ Seeds completados exitosamente!\n";
        echo "==========================================\n\n";

    } catch (Exception $e) {
        echo "\n==========================================\n";
        echo "❌ Error durante los seeds:\n";
        echo $e->getMessage() . "\n";
        echo "==========================================\n\n";
        exit(1);
    }
} else {
    echo "⚠️ Este script debe ejecutarse desde línea de comandos:\n";
    echo "php seeds/index.php\n";
}
