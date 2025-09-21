<?php
/**
 * GOAL ENTITY - Entidad para metas de ahorro
 *
 * Cada propiedad pública se convierte automáticamente en una columna de la tabla
 */

class Goal {
    /**
     * ID único de la meta (clave primaria, auto-incremento)
     * @type int primary auto_increment
     */
    public $id;

    /**
     * ID del usuario propietario
     * @type int not null
     */
    public $userId;

    /**
     * Título de la meta
     * @type varchar(100) not null
     */
    public $title;

    /**
     * Descripción de la meta
     * @type text
     */
    public $description;

    /**
     * Monto objetivo
     * @type decimal(10,2) not null
     */
    public $targetAmount;

    /**
     * Monto actual ahorrado
     * @type decimal(10,2) default 0.00
     */
    public $currentAmount;

    /**
     * Fecha límite para alcanzar la meta
     * @type date
     */
    public $deadline;

    /**
     * Estado de la meta
     * @type enum('active','completed','paused','cancelled') default 'active'
     */
    public $status;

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
        return 'goals';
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
