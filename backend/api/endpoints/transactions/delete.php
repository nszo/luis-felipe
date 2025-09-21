<?php
/**
 * Endpoint: DELETE /transactions/{id}/delete
 * Elimina una transacción específica
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Logger.php';
require_once __DIR__ . '/../../../middlewares/Auth.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    Response::error('Método no permitido', 405);
}

// Obtener usuario autenticado
$user = Auth::require();

// Obtener ID de la transacción desde la URL
$urlParts = $_REQUEST['url_parts'] ?? [];
$transactionId = $urlParts[2] ?? null; // /transactions/{id}/delete

if (!$transactionId || !is_numeric($transactionId)) {
    Response::error('ID de transacción inválido', 400);
}

try {
    // Obtener conexión segura a la base de datos
    $db = getSecureDB();

    // Verificar que la transacción existe y pertenece al usuario
    $sql = "SELECT * FROM transactions WHERE id = ? AND userId = ?";
    $stmt = $db->query($sql, [$transactionId, $user['id']]);
    $transaction = $stmt->fetch();

    if (!$transaction) {
        Response::notFound('Transacción no encontrada');
    }

    // Eliminar la transacción
    $deleteSql = "DELETE FROM transactions WHERE id = ? AND userId = ?";
    $db->query($deleteSql, [$transactionId, $user['id']]);

    // Actualizar estadísticas del usuario
    $stats = $user['stats'] ? json_decode($user['stats'], true) : [
        'totalSavings' => 0,
        'totalIncome' => 0,
        'totalExpenses' => 0,
        'streak' => 0
    ];

    if ($transaction['type'] === 'income') {
        $stats['totalIncome'] -= $transaction['amount'];
    } else {
        $stats['totalExpenses'] -= $transaction['amount'];
    }

    $stats['totalSavings'] = $stats['totalIncome'] - $stats['totalExpenses'];

    // Actualizar estadísticas en la base de datos
    $updateSql = "UPDATE users SET stats = ?, updatedAt = NOW() WHERE id = ?";
    $db->query($updateSql, [json_encode($stats), $user['id']]);

    // Log de transacción eliminada
    Logger::api('Transaction deleted', [
        'user_id' => $user['id'],
        'transaction_id' => $transactionId,
        'type' => $transaction['type'],
        'amount' => $transaction['amount']
    ]);

    Response::success(null, 'Transacción eliminada exitosamente');

} catch (Exception $e) {
    Logger::error('Transaction deletion error', ['error' => $e->getMessage()]);
    Response::error('Error al eliminar la transacción', 500);
}
?>
