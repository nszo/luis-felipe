<?php
/**
 * NOTIFICATION ENTITY - Entidad para notificaciones
 *
 * Cada propiedad pública se convierte automáticamente en una columna de la tabla
 */

class Notification {
    /**
     * ID único de la notificación (clave primaria, auto-incremento)
     * @type int primary auto_increment
     */
    public $id;

    /**
     * ID del usuario destinatario
     * @type int not null
     */
    public $userId;

    /**
     * Tipo de notificación
     * @type varchar(50) not null
     */
    public $type;

    /**
     * Título de la notificación
     * @type varchar(100) not null
     */
    public $title;

    /**
     * Mensaje de la notificación
     * @type text not null
     */
    public $message;

    /**
     * Datos adicionales en JSON
     * @type json
     */
    public $data;

    /**
     * Estado de la notificación
     * @type enum('unread','read','archived') default 'unread'
     */
    public $status;

    /**
     * Fecha de creación
     * @type timestamp default current_timestamp
     */
    public $createdAt;

    /**
     * Fecha de lectura
     * @type timestamp null
     */
    public $readAt;

    /**
     * Obtiene el nombre de la tabla correspondiente a esta entidad
     */
    public static function getTableName() {
        return 'notifications';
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
