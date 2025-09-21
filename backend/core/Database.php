<?php
/**
 * DATABASE WRAPPER - Wrapper seguro para la API
 *
 * Este archivo permite usar la base de datos desde la API
 * sin exponer credenciales directas
 */

// Marcar acceso como seguro
define('SECURE_ACCESS', true);

// Cargar la clase Database
require_once __DIR__ . '/../db.php';

/**
 * Función helper segura para la API
 */
function getSecureDB() {
    return Database::getInstance();
}

/**
 * Función helper para PDO seguro
 */
function getSecurePDO() {
    return Database::getInstance()->getConnection();
}
