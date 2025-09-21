<?php
/**
 * Endpoint: POST /transactions/create
 * Crea una nueva transacción
 */

require_once __DIR__ . '/../../../core/Response.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Logger.php';
require_once __DIR__ . '/../../../middlewares/Auth.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Método no permitido', 405);
}

// Obtener usuario autenticado
$user = Auth::require();

// Obtener datos de entrada
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    Response::validationError(['input' => ['Datos JSON requeridos']]);
}

// Validar datos de entrada
require_once __DIR__ . '/../../../security/Validator.php';

$validated = Validator::validateTransaction($input);

try {
    // Obtener conexión segura a la base de datos
    $db = getSecureDB();

    // Preparar datos para inserción
    $data = [
        'userId' => $user['id'],
        'type' => $validated['type'],
        'amount' => $validated['amount'],
        'category' => $validated['category'],
        'description' => $validated['description'] ?? '',
        'date' => $validated['date'] ?? date('Y-m-d'),
        'tags' => json_encode($validated['tags'] ?? []),
        'createdAt' => date('Y-m-d H:i:s'),
        'updatedAt' => date('Y-m-d H:i:s')
    ];

    // Insertar transacción
    $sql = "INSERT INTO transactions (userId, type, amount, category, description, date, tags, createdAt, updatedAt) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->query($sql, [
        $data['userId'],
        $data['type'],
        $data['amount'],
        $data['category'],
        $data['description'],
        $data['date'],
        $data['tags'],
        $data['createdAt'],
        $data['updatedAt']
    ]);

    $transactionId = $db->lastInsertId();

    // Actualizar estadísticas del usuario
    $stats = $user['stats'] ? json_decode($user['stats'], true) : [
        'totalSavings' => 0,
        'totalIncome' => 0,
        'totalExpenses' => 0,
        'streak' => 0
    ];

    if ($validated['type'] === 'income') {
        $stats['totalIncome'] += $validated['amount'];
    } else {
        $stats['totalExpenses'] += $validated['amount'];
    }

    $stats['totalSavings'] = $stats['totalIncome'] - $stats['totalExpenses'];

    // Actualizar estadísticas en la base de datos
    $sql = "UPDATE users SET stats = ?, updatedAt = NOW() WHERE id = ?";
    $db->query($sql, [json_encode($stats), $user['id']]);

    // Log de transacción creada
    Logger::api('Transaction created', [
        'user_id' => $user['id'],
        'transaction_id' => $transactionId,
        'type' => $validated['type'],
        'amount' => $validated['amount']
    ]);

    Response::success([
        'transaction' => [
            'id' => $transactionId,
            'userId' => $data['userId'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'category' => $data['category'],
            'description' => $data['description'],
            'date' => $data['date'],
            'tags' => json_decode($data['tags']),
            'createdAt' => $data['createdAt'],
            'updatedAt' => $data['updatedAt']
        ]
    ], 'Transacción creada exitosamente');

} catch (Exception $e) {
    Logger::error('Transaction creation error', ['error' => $e->getMessage()]);
    Response::error('Error al crear la transacción', 500);
}
?>
