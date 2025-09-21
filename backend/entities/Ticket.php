<?php
/**
 * TICKET ENTITY - Entidad para tickets de soporte
 *
 * Cada propiedad pública se convierte automáticamente en una columna de la tabla
 */

class Ticket {
    /**
     * ID único del ticket (clave primaria, auto-incremento)
     * @type int primary auto_increment
     */
    public $id;

    /**
     * ID del usuario que creó el ticket
     * @type int not null
     */
    public $userId;

    /**
     * Título del ticket
     * @type varchar(200) not null
     */
    public $title;

    /**
     * Descripción del problema
     * @type text not null
     */
    public $description;

    /**
     * Categoría del ticket
     * @type varchar(50) not null
     */
    public $category;

    /**
     * Prioridad del ticket
     * @type enum('low','medium','high','urgent') default 'medium'
     */
    public $priority;

    /**
     * Estado del ticket
     * @type enum('open','in_progress','resolved','closed') default 'open'
     */
    public $status;

    /**
     * Respuesta del administrador
     * @type text
     */
    public $adminResponse;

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
     * Fecha de resolución
     * @type timestamp null
     */
    public $resolvedAt;

    /**
     * Obtiene el nombre de la tabla correspondiente a esta entidad
     */
    public static function getTableName() {
        return 'tickets';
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
