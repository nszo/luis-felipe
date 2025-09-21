<?php
/**
 * Endpoint: GET /transactions/categories
 * Obtiene las categorías disponibles para transacciones
 */

require_once __DIR__ . '/../../../core/Response.php';

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Método no permitido', 405);
}

$categories = [
    'income' => [
        'Salario',
        'Freelance',
        'Inversiones',
        'Ventas',
        'Bonificaciones',
        'Otros ingresos'
    ],
    'expense' => [
        'Alimentación',
        'Transporte',
        'Vivienda',
        'Entretenimiento',
        'Salud',
        'Educación',
        'Ropa',
        'Servicios',
        'Otros gastos'
    ]
];

Response::success($categories, 'Categorías obtenidas exitosamente');
?>
