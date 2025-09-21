<?php
/**
 * TRANSACTION ENTITY - Entidad para transacciones
 *
 * Cada propiedad pública se convierte automáticamente en una columna de la tabla
 */

class Transaction {
    /**
     * ID único de la transacción (clave primaria, auto-incremento)
     * @type int primary auto_increment
     */
    public $id;

    /**
     * ID del usuario propietario
     * @type int not null
     */
    public $userId;

    /**
     * Tipo de transacción
     * @type enum('income','expense') not null
     */
    public $type;

    /**
     * Monto de la transacción
     * @type decimal(10,2) not null
     */
    public $amount;

    /**
     * Categoría de la transacción
     * @type varchar(100) not null
     */
    public $category;

    /**
     * Descripción de la transacción
     * @type text
     */
    public $description;

    /**
     * Fecha de la transacción
     * @type date not null
     */
    public $date;

    /**
     * Tags de la transacción en JSON
     * @type json
     */
    public $tags;

    /**
     * Fecha de creación
     * @type timestamp default current_timestamp
     */
    public $createdAt;

    /**
     * Fecha de última actualización
     * @type timestamp default current_timestamp on update current_timestamp
     */
    public $updatedAt;

    /**
     * Obtiene el nombre de la tabla correspondiente a esta entidad
     */
    public static function getTableName() {
        return 'transactions';
    }

    /**
     * Constructor opcional para inicializar propiedades
     */
    public function __construct($data = []) {
        foreach ($data as $property => $value) {
            if (property_exists($this, $property)) {
                $this->$property = $value;
            }
        }
    }

    /**
     * Convierte la entidad a array
     */
    public function toArray() {
        $reflection = new ReflectionClass($this);
        $properties = $reflection->getProperties(ReflectionProperty::IS_PUBLIC);

        $data = [];
        foreach ($properties as $property) {
            $data[$property->getName()] = $this->{$property->getName()};
        }

        return $data;
    }
}
