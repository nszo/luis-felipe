<?php
/**
 * Endpoint: GET /transactions
 * Obtiene las transacciones del usuario autenticado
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

    // Obtener parámetros de consulta
    $type = $_GET['type'] ?? null;
    $limit = min((int)($_GET['limit'] ?? 50), 100); // Máximo 100
    $offset = (int)($_GET['offset'] ?? 0);

    // Construir consulta
    $sql = "SELECT id, userId, type, amount, category, description, date, tags, createdAt, updatedAt
            FROM transactions 
            WHERE userId = ?";
    $params = [$user['id']];

    if ($type && in_array($type, ['income', 'expense'])) {
        $sql .= " AND type = ?";
        $params[] = $type;
    }

    $sql .= " ORDER BY date DESC, createdAt DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $db->query($sql, $params);
    $transactions = $stmt->fetchAll();

    // Decodificar tags JSON
    foreach ($transactions as &$transaction) {
        $transaction['tags'] = $transaction['tags'] ? json_decode($transaction['tags'], true) : [];
    }

    // Obtener total de transacciones para paginación
    $countSql = "SELECT COUNT(*) as total FROM transactions WHERE userId = ?";
    $countParams = [$user['id']];

    if ($type && in_array($type, ['income', 'expense'])) {
        $countSql .= " AND type = ?";
        $countParams[] = $type;
    }

    $countStmt = $db->query($countSql, $countParams);
    $total = $countStmt->fetch()['total'];

    Response::paginated($transactions, [
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset,
        'has_more' => ($offset + $limit) < $total
    ], 'Transacciones obtenidas exitosamente');

} catch (Exception $e) {
    Response::error('Error al obtener transacciones', 500);
}
?>
