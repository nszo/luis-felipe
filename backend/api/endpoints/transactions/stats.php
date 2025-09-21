<?php
/**
 * Endpoint: GET /transactions/stats
 * Obtiene estadísticas de transacciones del usuario autenticado
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../middlewares/Auth.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Método no permitido', 405);
}

// Obtener usuario autenticado
$user = Auth::require();

try {
    // Obtener conexión segura a la base de datos
    $db = getSecureDB();

    // Obtener estadísticas básicas
    $sql = "SELECT 
                COUNT(*) as transactionCount,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as totalIncome,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as totalExpenses
            FROM transactions 
            WHERE userId = ?";

    $stmt = $db->query($sql, [$user['id']]);
    $stats = $stmt->fetch();

    // Calcular ahorros
    $totalSavings = $stats['totalIncome'] - $stats['totalExpenses'];

    // Obtener estadísticas por categoría
    $categorySql = "SELECT 
                        category,
                        type,
                        SUM(amount) as total,
                        COUNT(*) as count
                    FROM transactions 
                    WHERE userId = ? 
                    GROUP BY category, type
                    ORDER BY total DESC";

    $categoryStmt = $db->query($categorySql, [$user['id']]);
    $categoryStats = $categoryStmt->fetchAll();

    // Obtener estadísticas por mes (últimos 6 meses)
    $monthlySql = "SELECT 
                        DATE_FORMAT(date, '%Y-%m') as month,
                        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expenses
                    FROM transactions 
                    WHERE userId = ? 
                        AND date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                    GROUP BY DATE_FORMAT(date, '%Y-%m')
                    ORDER BY month DESC";

    $monthlyStmt = $db->query($monthlySql, [$user['id']]);
    $monthlyStats = $monthlyStmt->fetchAll();

    Response::success([
        'totalIncome' => (float)$stats['totalIncome'],
        'totalExpenses' => (float)$stats['totalExpenses'],
        'totalSavings' => (float)$totalSavings,
        'transactionCount' => (int)$stats['transactionCount'],
        'categoryStats' => $categoryStats,
        'monthlyStats' => $monthlyStats
    ], 'Estadísticas obtenidas exitosamente');

} catch (Exception $e) {
    Response::error('Error al obtener estadísticas', 500);
}
?>